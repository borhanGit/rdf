<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\MoneyTransaction;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MoneyService
{
    /**
     * Shared ledger query for the money page and the expense report (§5):
     * type / category / date-range filters, newest first, references eager-loaded.
     */
    public function ledger(Request $request): Builder
    {
        $query = MoneyTransaction::with('reference')->latest();

        if ($request->filled('type') && $request->input('type') !== 'all') {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('category')) {
            $expenseIds = Expense::where('category', $request->input('category'))->pluck('id');
            $query->where(function ($q) use ($expenseIds) {
                $q->where('reference_type', Expense::class)->whereIn('reference_id', $expenseIds);
            });
        }

        if ($request->filled('from')) {
            $query->whereDate('transaction_date', '>=', Carbon::parse($request->input('from')));
        }

        if ($request->filled('to')) {
            $query->whereDate('transaction_date', '<=', Carbon::parse($request->input('to')));
        }

        return $query;
    }

    /**
     * Type filter options for the ledger UI (money page parity): other cash
     * in/out stay out of the dropdown but still appear in results.
     */
    public function ledgerTypes()
    {
        return collect(MoneyTransaction::$directionMap)->except([
            MoneyTransaction::TYPE_OTHER_CASH_IN,
            MoneyTransaction::TYPE_OTHER_CASH_OUT,
        ]);
    }

    /**
     * Category filter options for the ledger UI (business-specific list).
     */
    public function ledgerCategories(): array
    {
        return ExpenseCategory::where('business_id', Business::forCurrent()->id)
            ->orderBy('name')
            ->pluck('name')
            ->toArray();
    }

    /**
     * The single entry point for every ledger write. Direction is derived from
     * the type map (and re-derived by the model's saving hook) so the ledger
     * can never desync.
     */
    public function record(
        string $type,
        float $amount,
        ?Carbon $date = null,
        $reference = null,
        ?string $description = null
    ): MoneyTransaction {
        return MoneyTransaction::create([
            'business_id' => Business::forCurrent()->id,
            'type' => $type,
            'amount' => round($amount, 0),
            'transaction_date' => $date?->toDateString() ?? today()->toDateString(),
            'reference_type' => $reference ? get_class($reference) : null,
            'reference_id' => $reference?->getKey(),
            'description' => $description,
        ]);
    }

    public function recordRefund(Order $order, float $amount, ?Carbon $date = null, ?string $description = null): MoneyTransaction
    {
        return $this->record(
            MoneyTransaction::TYPE_SALE_REFUND,
            $amount,
            $date,
            $order,
            $description ?? "Refund for order {$order->order_number}"
        );
    }

    public function availableCash(?Carbon $since = null): float
    {
        $sum = MoneyTransaction::query()
            ->when($since !== null, fn ($q) => $q->whereDate('transaction_date', '>=', $since))
            ->get()
            ->reduce(
                fn ($sum, MoneyTransaction $t) => $sum + ($t->direction === MoneyTransaction::DIRECTION_IN ? (float) $t->amount : -(float) $t->amount),
                0
            );

        return round((float) $sum, 0);
    }

    public function todayIn(): float
    {
        return round((float) MoneyTransaction::cashIn()->forDate(today())->sum('amount'), 0);
    }

    public function todayOut(): float
    {
        return round((float) MoneyTransaction::cashOut()->forDate(today())->sum('amount'), 0);
    }

    public function monthIn(): float
    {
        return round((float) MoneyTransaction::cashIn()
            ->whereBetween('transaction_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('amount'), 0);
    }

    public function monthOut(): float
    {
        return round((float) MoneyTransaction::cashOut()
            ->whereBetween('transaction_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('amount'), 0);
    }

    public function openingCash(): float
    {
        return round((float) setting('opening_cash', 0), 0);
    }

    /**
     * The cash balance at the start of the day: today's balance minus today's
     * cash in plus today's cash out (§14.6).
     */
    public function startingCash(): float
    {
        return round($this->availableCash() - $this->todayIn() + $this->todayOut(), 0);
    }
}
