<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Expense;
use App\Models\MonthlyClosing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Purchase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MonthlyClosingService
{
    /**
     * Find the next calendar month that should be closed.
     * Returns [start, end] Carbon pair, or null if all months are closed.
     */
    public function nextMonthToClose(): ?array
    {
        $firstActivity = $this->firstActivityMonth();
        if (! $firstActivity) {
            return null;
        }

        $closedMonths = MonthlyClosing::where('status', MonthlyClosing::STATUS_CLOSED)
            ->pluck('period_end')
            ->map(fn ($d) => Carbon::parse($d)->startOfMonth()->timestamp)
            ->toArray();

        $lastFinishedMonth = now()->subMonth()->startOfMonth();

        $check = $firstActivity->copy()->startOfMonth();
        while ($check->lte($lastFinishedMonth)) {
            if (! in_array($check->timestamp, $closedMonths)) {
                return [
                    'start' => $check->copy()->startOfMonth(),
                    'end' => $check->copy()->endOfMonth(),
                ];
            }
            $check->addMonth();
        }

        return null;
    }

    public function runningMonthData(): ?array
    {
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        $isClosed = MonthlyClosing::where('status', MonthlyClosing::STATUS_CLOSED)
            ->where('period_start', $start->toDateString())
            ->exists();

        if ($isClosed) {
            return null;
        }

        return array_merge(
            ['start' => $start, 'end' => $end],
            $this->liveMonthData($start, $end)
        );
    }

    /**
     * Get live data for a given month (for the view).
     */
    public function liveMonthData(Carbon $start, Carbon $end): array
    {
        $periodStart = $start->copy()->startOfMonth();
        $periodEnd = $end->copy()->endOfMonth();
        $openingStock = $this->openinForMonth($periodStart);

        $totalSales = round((float) Order::query()
            ->where(Order::realized())
            ->whereBetween('paid_at', [$periodStart, $periodEnd])
            ->sum(DB::raw('subtotal - discount')), 0);

        $purchasesValue = round((float) Purchase::whereBetween('purchase_date', [$periodStart, $periodEnd])->sum('total_amount'), 0);

        $totalExpenses = round((float) Expense::whereBetween('expense_date', [$periodStart, $periodEnd])->sum('amount'), 0);

        $estimatedStock = $this->estimatedStockValue();
        $cogs = $this->costOfGoodsSold($periodStart, $periodEnd);
        $deliveryCost = Order::totalDeliveryCost($periodStart, $periodEnd);
        $grossProfit = round($totalSales - $cogs - $deliveryCost, 0);
        $netProfit = round($grossProfit - $totalExpenses, 0);

        return [
            'total_sales' => $totalSales,
            'purchases_value' => $purchasesValue,
            'total_expenses' => $totalExpenses,
            'delivery_cost' => $deliveryCost,
            'opening_stock' => $openingStock,
            'estimated_stock' => $estimatedStock,
            'cost_of_goods_sold' => $cogs,
            'gross_profit' => $grossProfit,
            'net_profit' => $netProfit,
            'customer_due' => $this->totalCustomerDue(),
            'supplier_payable' => $this->totalSupplierPayable(),
            'available_cash' => app(MoneyService::class)->availableCash(),
        ];
    }

    /**
     * Close a calendar month in one step. Creates the MonthlyClosing record
     * as 'closed' immediately with all data and business position snapshot.
     */
    public function closeMonth(Carbon $start, Carbon $end, float $closingStockValue): MonthlyClosing
    {
        $periodStart = $start->copy()->startOfMonth();
        $periodEnd = $end->copy()->endOfMonth();

        $exists = MonthlyClosing::where('period_start', $periodStart->toDateString())
            ->where('period_end', $periodEnd->toDateString())
            ->exists();
        if ($exists) {
            throw new \Exception("{$periodStart->format('F Y')} is already closed.");
        }

        $openingStock = $this->openinForMonth($periodStart);
        $purchasesValue = round((float) Purchase::whereBetween('purchase_date', [$periodStart, $periodEnd])->sum('total_amount'), 0);
        $totalSales = round((float) Order::query()
            ->where(Order::realized())
            ->whereBetween('paid_at', [$periodStart, $periodEnd])
            ->sum(DB::raw('subtotal - discount')), 0);
        $totalExpenses = round((float) Expense::whereBetween('expense_date', [$periodStart, $periodEnd])->sum('amount'), 0);

        $closingStockValue = round($closingStockValue, 0);
        $cogs = $this->costOfGoodsSold($periodStart, $periodEnd);
        $deliveryCost = Order::totalDeliveryCost($periodStart, $periodEnd);
        $grossProfit = round($totalSales - $cogs - $deliveryCost, 0);
        $estimatedProfit = round($grossProfit - $totalExpenses, 0);

        $customerDue = $this->totalCustomerDue();
        $supplierPayable = $this->totalSupplierPayable();
        $closingCash = app(MoneyService::class)->availableCash();

        return MonthlyClosing::create([
            'business_id' => Business::forCurrent()->id,
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodEnd->toDateString(),
            'opening_stock_value' => $openingStock,
            'purchases_value' => $purchasesValue,
            'closing_stock_value' => $closingStockValue,
            'cost_of_products_sold' => $cogs,
            'total_sales' => $totalSales,
            'gross_profit' => $grossProfit,
            'total_expenses' => $totalExpenses,
            'estimated_profit' => $estimatedProfit,
            'customer_due' => $customerDue,
            'supplier_payable' => $supplierPayable,
            'closing_cash' => $closingCash,
            'status' => MonthlyClosing::STATUS_CLOSED,
            'closed_at' => now(),
        ]);
    }

    /**
     * True when a closed closing covers the given date. Used by the
     * read-only guard on order/purchase/expense mutations.
     */
    public function isPeriodLocked(Carbon $date): bool
    {
        return MonthlyClosing::query()
            ->where('status', MonthlyClosing::STATUS_CLOSED)
            ->whereDate('period_start', '<=', $date)
            ->whereDate('period_end', '>=', $date)
            ->exists();
    }

    /**
     * Opening stock value for a given month. Uses the previous closed
     * month's closing_stock_value if available, otherwise falls back
     * to the onboarding opening_stock_value.
     */
    public function openinForMonth(Carbon $monthStart): float
    {
        $previousClosed = MonthlyClosing::where('status', MonthlyClosing::STATUS_CLOSED)
            ->where('period_end', '<', $monthStart->toDateString())
            ->orderByDesc('period_end')
            ->first();

        if ($previousClosed) {
            return (float) $previousClosed->closing_stock_value;
        }

        return $this->openingStockValue();
    }

    /**
     * Current stock valued at buying price — used as the first month's
     * opening stock value when no previous closed month exists.
     */
    public function estimatedStockValue(): float
    {
        $regular = (float) Product::where('track_stock', true)
            ->where('variant_product', false)
            ->selectRaw('COALESCE(SUM(stock_qty * buying_price), 0) as total')
            ->value('total');

        $variants = (float) ProductStock::query()
            ->whereHas('product', fn ($q) => $q->where('track_stock', true)->where('variant_product', true))
            ->selectRaw('COALESCE(SUM(qty * buying_price), 0) as total')
            ->value('total');

        return round($regular + $variants, 0);
    }

    /**
     * Total opening-stock value for the first month, computed from each
     * product's opening-stock quantity valued at its buying price.
     */
    public function openingStockValue(): float
    {
        $regular = (float) Product::where('track_stock', true)
            ->where('variant_product', false)
            ->selectRaw('COALESCE(SUM(COALESCE(opening_stock_qty, stock_qty) * buying_price), 0) as total')
            ->value('total');

        $variants = (float) ProductStock::query()
            ->whereHas('product', fn ($q) => $q->where('track_stock', true))
            ->selectRaw('COALESCE(SUM(COALESCE(opening_stock_qty, qty) * buying_price), 0) as total')
            ->value('total');

        return round($regular + $variants, 0);
    }

    public function totalCustomerDue(): float
    {
        return (float) Order::whereIn('payment_status', [Order::PAYMENT_DUE, Order::PAYMENT_PARTIAL])
            ->sum('due_amount');
    }

    public function totalSupplierPayable(): float
    {
        return (float) Purchase::sum('due_amount');
    }

    public function liveEstimatedProfit(): float
    {
        $start = Carbon::now()->startOfMonth();
        $end = Carbon::now()->endOfMonth();

        $totalSales = round((float) Order::query()
            ->where(Order::realized())
            ->whereBetween('paid_at', [$start, $end])
            ->sum(DB::raw('subtotal - discount')), 0);

        $totalExpenses = round((float) Expense::whereBetween('expense_date', [$start, $end])->sum('amount'), 0);

        $cogs = $this->costOfGoodsSold($start, $end);
        $deliveryCost = Order::totalDeliveryCost($start, $end);
        $grossProfit = round($totalSales - $cogs - $deliveryCost, 0);

        return round($grossProfit - $totalExpenses, 0);
    }

    /**
     * COGS using order_item buying_price snapshots (for live dashboard estimate).
     * This is separate from the formal closing COGS formula: opening + purchases - closing.
     */
    public function costOfGoodsSold(Carbon $start, Carbon $end): float
    {
        return round((float) OrderItem::query()
            ->whereHas('order', function ($q) use ($start, $end) {
                $q->where(Order::realized())
                    ->whereBetween('paid_at', [$start, $end]);
            })
            ->sum(DB::raw('quantity * buying_price')), 0);
    }

    /**
     * Find the earliest month with any activity (order, purchase, or expense).
     * Falls back to the business creation month if no activity exists yet.
     */
    private function firstActivityMonth(): ?Carbon
    {
        $firstOrder = Order::min('created_at');
        $firstPurchase = Purchase::min('purchase_date');
        $firstExpense = Expense::min('expense_date');

        $dates = array_filter([$firstOrder, $firstPurchase, $firstExpense]);

        if (empty($dates)) {
            return now()->startOfMonth();
        }

        return Carbon::parse(min($dates))->startOfMonth();
    }
}
