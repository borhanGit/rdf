<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CollectCustomerDueRequest;
use App\Http\Requests\CourierCollectionRequest;
use App\Http\Requests\DuePaymentRequest;
use App\Models\Expense;
use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use App\Services\MoneyService;
use App\Services\MonthlyClosingService;
use App\Services\OrderService;
use App\Services\StarCustomerService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PDF;

class ReportController extends Controller
{
    public function __construct(protected MoneyService $money)
    {
        $this->middleware(['permission:view_reports'])->only(['index', 'products', 'customers', 'seasonal', 'due', 'duePdf', 'dueOrders', 'dueOrdersPdf', 'profitLoss', 'profitLossPdf', 'collections', 'collectionsPdf', 'expense', 'expensePdf', 'purchaseSale', 'purchaseSalePdf']);
        // Cash collection mutates the ledger (AGENTS §10) — requires edit_orders,
        // not just view_reports (matches OrderController::collectDuePayment).
        $this->middleware(['permission:edit_orders'])->only(['payDue', 'collectCash', 'courierCollect']);
    }

    public function index()
    {
        return view('admin.reports.index');
    }

    protected function dateRange(Request $request): array
    {
        $from = $request->input('from')
            ? Carbon::parse($request->input('from'))->startOfDay()
            : now()->startOfMonth();
        $to = $request->input('to')
            ? Carbon::parse($request->input('to'))->endOfDay()
            : now()->endOfDay();

        return [$from, $to];
    }

    public function products(Request $request)
    {
        [$from, $to] = $this->dateRange($request);

        $rows = OrderItem::query()
            ->select([
                'product_id',
                'product_name',
                'variant',
                'variation_id',
            ])
            ->selectRaw('SUM(quantity) as total_qty')
            ->selectRaw('SUM(line_total) as total_revenue')
            ->leftJoin('orders', 'orders.id', '=', 'order_items.order_id')
            ->where(Order::realized('orders'))
            ->whereBetween('orders.paid_at', [$from, $to])
            ->groupBy('product_id', 'product_name', 'variant', 'variation_id')
            ->orderByDesc('total_revenue')
            ->get();

        $byProduct = $rows->groupBy('product_id')->map(fn ($g) => [
            'name' => $g->first()->product_name,
            'sku' => $g->first()->product_sku,
            'total_qty' => $g->sum('total_qty'),
            'total_revenue' => $g->sum('total_revenue'),
            'variants' => $g,
        ])->sortByDesc('total_revenue');

        return view('admin.reports.products', [
            'rows' => $this->paginateCollection($byProduct),
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
        ]);
    }

    public function customers(Request $request)
    {
        [$from, $to] = $this->dateRange($request);
        $sort = $request->input('sort', 'spend');

        $starService = app(StarCustomerService::class);
        $starUserIds = $starService->starUserIdsThisMonth();

        $query = Order::query()
            ->select([
                'orders.user_id',
                'orders.customer_name',
                'orders.customer_phone',
                'orders.customer_email',
            ])
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('SUM(subtotal - discount) as total_spend')
            ->selectRaw('SUM(discount) as total_discount')
            ->whereNotNull('orders.user_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', Order::STATUS_CANCELLED);

        if ($request->boolean('star')) {
            $query->whereIn('orders.user_id', $starUserIds);
        }

        $rows = $query
            ->groupBy('orders.user_id', 'orders.customer_name', 'orders.customer_phone', 'orders.customer_email')
            ->orderBy($sort === 'count' ? 'order_count' : 'total_spend', 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports.customers', [
            'rows' => $rows,
            'starUserIds' => $starUserIds,
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'sort' => $sort,
        ]);
    }

    public function seasonal(Request $request)
    {
        $productId = (int) $request->input('product_id');
        $window = (int) $request->input('window', 6);
        $excludeRecent = (bool) $request->input('exclude_recent');

        $end = now();
        $start = $end->copy()->subMonths($window);

        if ($productId) {
            $product = Product::findOrFail($productId);

            $buyers = OrderItem::query()
                ->select([
                    'orders.user_id',
                    'orders.customer_name',
                    'orders.customer_phone',
                    'orders.customer_email',
                ])
                ->selectRaw('MAX(orders.created_at) as last_order_at')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('order_items.product_id', $product->id)
                ->where('orders.status', '!=', Order::STATUS_CANCELLED)
                ->whereBetween('orders.created_at', [$start, $end])
                ->whereNotNull('orders.user_id')
                ->groupBy('orders.user_id', 'orders.customer_name', 'orders.customer_phone', 'orders.customer_email')
                ->get();

            $buyerIds = $buyers->pluck('user_id')->filter();
            $rows = User::whereIn('id', $buyerIds)->get();

            if ($excludeRecent) {
                $rows = $rows->filter(fn ($u) => ! $u->orders()->where('created_at', '>', $end)->exists());
            }

            $rows = $rows->map(function ($u) use ($buyers) {
                $b = $buyers->firstWhere('user_id', $u->id);

                return [
                    'name' => $u->name,
                    'phone' => $u->phone,
                    'email' => $u->email,
                    'last_order_at' => $b['last_order_at'] ?? null,
                ];
            });
        } else {
            $product = null;
            $rows = collect();
        }

        $products = Product::active()->get(['id', 'name']);

        return view('admin.reports.seasonal', [
            'product' => $product,
            'customers' => $this->paginateCollection($rows),
            'products' => $products,
            'window' => $window,
            'start' => $start->format('Y-m-d'),
            'end' => $end->format('Y-m-d'),
        ]);
    }

    public function due(Request $request)
    {
        $filter = $request->input('age', 'all');
        [$from, $to] = $this->dueRange($request, $filter);

        [$rows, $summary] = $this->dueRows($filter, $from, $to, $request->input('q'));

        return view('admin.reports.due', [
            'rows' => $this->paginateCollection($rows),
            'summary' => $summary,
            'filter' => $filter,
            'from' => $from,
            'to' => $to,
        ]);
    }

    /**
     * Lower bound for the "All" date preset: earliest record across the
     * tables the reports touch, so day-by-day breakdowns stay bounded.
     */
    private function allTimeStart(): Carbon
    {
        $earliest = collect([
            Order::min('created_at'),
            Expense::min('expense_date'),
            Purchase::min('purchase_date'),
        ])
            ->filter()
            ->map(fn ($date) => Carbon::parse($date))
            ->min();

        return $earliest ? $earliest->startOfDay() : now()->subYear()->startOfDay();
    }

    /**
     * Date bounds for the Due Customers age filter (page + PDF share, §5).
     * Presets only set the lower bound; "custom" honours date_from/date_to.
     */
    private function dueRange(Request $request, string $filter): array
    {
        return match ($filter) {
            'all' => [$this->allTimeStart(), now()->endOfDay()],
            '7' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            'month' => [now()->startOfMonth(), now()->endOfDay()],
            'year' => [now()->startOfYear(), now()->endOfDay()],
            'custom' => [
                Carbon::parse($request->input('date_from', now()->toDateString()))->startOfDay(),
                Carbon::parse($request->input('date_to', now()->toDateString()))->endOfDay(),
            ],
            default => [now()->startOfDay(), now()->endOfDay()],
        };
    }

    /**
     * Shared by the Due Customers page and its PDF: grouped, due-sorted
     * rows + summary for the active age filter (single source, §5).
     */
    private function dueRows(string $filter, ?Carbon $from = null, ?Carbon $to = null, ?string $search = null): array
    {
        $query = Order::query()
            ->whereIn('payment_status', [Order::PAYMENT_DUE, Order::PAYMENT_PARTIAL])
            ->with('user');

        $query->when($filter === 'today', fn ($q) => $q->whereDate('created_at', today()))
            ->when($filter === '7', fn ($q) => $q->where('created_at', '>=', now()->subDays(7)->startOfDay()))
            ->when($filter === 'month', fn ($q) => $q->where('created_at', '>=', now()->subMonth()->startOfDay()))
            ->when($filter === 'year', fn ($q) => $q->where('created_at', '>=', now()->subYear()->startOfDay()))
            ->when($filter === 'custom' && $from && $to, fn ($q) => $q->whereBetween('created_at', [$from, $to]));

        // Name/phone search across linked customers and walk-in order records.
        $query->when($search !== null && $search !== '', function ($q) use ($search) {
            $like = "%{$search}%";
            $q->where(function ($w) use ($like) {
                $w->whereHas('user', fn ($u) => $u
                    ->where('name', 'like', $like)
                    ->orWhere('phone', 'like', $like))
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('customer_phone', 'like', $like);
            });
        });

        // Age of OLDEST unpaid order per customer
        $rows = $query->get()
            ->groupBy('user_id')
            ->map(function ($orders) {
                $user = $orders->first()->user;
                $oldest = $orders->min('created_at');

                return [
                    'id' => $user?->id,
                    'customer' => $user ? $user->name : $orders->first()->customer_name,
                    'phone' => $user ? $user->phone : $orders->first()->customer_phone,
                    'orders' => $orders,
                    'total_due' => round((float) $orders->sum('due_amount') + (float) ($user?->previous_due ?? 0), 0),
                    'oldest_due_date' => $oldest,
                ];
            })
            ->sortByDesc('total_due');

        $summary = [
            'customers' => $rows->count(),
            'total_due' => $rows->sum('total_due'),
        ];

        return [$rows, $summary];
    }

    public function duePdf(Request $request)
    {
        $filter = $request->input('age', 'all');
        [$from, $to] = $this->dueRange($request, $filter);

        [$rows, $summary] = $this->dueRows($filter, $from, $to, $request->input('q'));

        $filterLabel = match ($filter) {
            'all' => 'All',
            '7' => 'Last 7 days',
            'month' => 'This month',
            'year' => 'This year',
            'custom' => 'Custom: '.$from->format('d M Y').' – '.$to->format('d M Y'),
            default => 'Today',
        };

        return $this->pdfAttachment('admin.reports.due-pdf', [
            'rows' => $rows,
            'summary' => $summary,
            'filterLabel' => $filterLabel,
        ], 'due-customers.pdf');
    }

    public function dueOrdersPdf(User $customer)
    {
        abort_if($customer->is_admin, 403);

        $dueOrders = $customer->orders()
            ->whereIn('payment_status', [Order::PAYMENT_DUE, Order::PAYMENT_PARTIAL])
            ->where('due_amount', '>', 0)
            ->oldest()
            ->get();

        return $this->pdfAttachment('admin.reports.due-orders-pdf', [
            'customer' => $customer,
            'dueOrders' => $dueOrders,
            'totalDue' => $customer->dueBalance(),
        ], 'due-orders-'.$customer->id.'.pdf');
    }

    /**
     * One attachment response shape for every report PDF (mPDF options
     * identical to the original profitLossPdf block, §5 reuse).
     */
    private function pdfAttachment(string $view, array $data, string $filename)
    {
        $pdf = PDF::loadView($view, $data, [], [
            'instanceConfigurator' => function ($mpdf) {
                $mpdf->useSubstitutions = true;
                $mpdf->backupSubsFont = ['dejavusanscondensed'];
                $mpdf->autoScriptToLang = true;
                $mpdf->autoLangToFont = true;
            },
        ]);

        return response($pdf->output())
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    /**
     * Paginate an already-built report collection (grouped/mapped rows that
     * cannot use QueryBuilder pagination). Summary cards are computed from the
     * FULL collection before this is called, so totals never shrink to the
     * current page.
     */
    private function paginateCollection(Collection $rows, int $perPage = 20, string $pageName = 'page'): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage($pageName);

        return new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => $pageName, 'query' => request()->query()]
        );
    }

    public function dueOrders(User $customer)
    {
        abort_if($customer->is_admin, 403);

        $dueOrders = $customer->orders()
            ->whereIn('payment_status', [
                Order::PAYMENT_DUE,
                Order::PAYMENT_PARTIAL,
            ])
            ->where('due_amount', '>', 0)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.reports.due_orders', [
            'customer' => $customer,
            'dueOrders' => $dueOrders,
            'totalDue' => $customer->dueBalance(),
        ]);
    }

    public function collectCash(CollectCustomerDueRequest $request, User $customer)
    {
        abort_if($customer->is_admin, 403);

        $validated = $request->validated();

        // Oldest due first — the same allocation order as Pay Supplier.
        $dueOrders = $customer->orders()
            ->whereIn('payment_status', [Order::PAYMENT_DUE, Order::PAYMENT_PARTIAL])
            ->where('due_amount', '>', 0)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        if ($dueOrders->isEmpty() && (float) $customer->previous_due <= 0) {
            return back()->withErrors(['message' => 'No outstanding balance owed by this customer.']);
        }

        // §10.9: guard on the date the money actually moves — the parsed
        // request date, not today(). Otherwise a collection backdated into a
        // closed month would slip past the guard.
        $paymentDate = ($validated['date'] ?? null)
            ? Carbon::parse($validated['date'])->startOfDay()
            : today();

        if (app(MonthlyClosingService::class)->isPeriodLocked($paymentDate)) {
            return back()->withErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        }

        try {
            app(OrderService::class)->collectCashAcross(
                $dueOrders,
                (float) $validated['amount'],
                auth()->id(),
                $paymentDate,
                $validated['note'] ?? null,
                $customer
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with(
            'success',
            'Cash payment of '.format_price($validated['amount']).' recorded successfully.'
        );
    }

    public function payDue(DuePaymentRequest $request, User $customer, Order $order)
    {
        abort_if($customer->is_admin, 403);

        abort_unless($order->user_id === $customer->id, 404);

        if ($order->due_amount <= 0) {
            return back()->with('error', 'This order has no outstanding due amount.');
        }

        // The money moves today (cash in hand now), so the guard is on today's
        // date — not the order's date.
        if (app(MonthlyClosingService::class)->isPeriodLocked(today())) {
            return back()->withErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        }

        $validated = $request->validated();
        try {
            app(OrderService::class)->collectDuePayment(
                $order,
                (float) $validated['amount'],
                null,
                auth()->id()
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with(
            'success',
            'Cash payment of '.format_price($validated['amount']).' recorded successfully.'
        );
    }

    public function profitLoss(Request $request)
    {
        $filter = $request->input('age', 'all');

        [$from, $to] = match ($filter) {
            'all' => [$this->allTimeStart(), now()->endOfDay()],
            '7' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            'month' => [now()->startOfMonth(), now()->endOfDay()],
            'last_month' => [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()],
            'year' => [now()->startOfYear(), now()->endOfDay()],
            'custom' => [
                Carbon::parse($request->input('date_from', now()->toDateString()))->startOfDay(),
                Carbon::parse($request->input('date_to', now()->toDateString()))->endOfDay(),
            ],
            default => [now()->startOfDay(), now()->endOfDay()],
        };

        $totalSales = round((float) Order::query()
            ->where(Order::realized())
            ->whereBetween('paid_at', [$from, $to])
            ->sum(DB::raw('subtotal - discount')), 0);

        $totalCost = round((float) OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where(Order::realized('orders'))
            ->whereBetween('orders.paid_at', [$from, $to])
            ->sum(DB::raw('order_items.quantity * order_items.buying_price')), 0);

        $totalExpenses = round((float) Expense::whereBetween('expense_date', [$from, $to])->sum('amount'), 0);

        $deliveryCost = Order::totalDeliveryCost($from, $to);
        $profit = $totalSales - $totalCost - $deliveryCost;
        $netProfit = $profit - $totalExpenses;

        $daily = $this->paginateCollection($this->dailyBreakdown($from, $to), 15);

        return view('admin.reports.profit-loss', compact(
            'filter', 'from', 'to', 'totalSales', 'totalCost', 'totalExpenses', 'deliveryCost',
            'profit', 'netProfit', 'daily'
        ));
    }

    public function profitLossPdf(Request $request)
    {
        $filter = $request->input('age', 'all');

        [$from, $to] = match ($filter) {
            'all' => [$this->allTimeStart(), now()->endOfDay()],
            '7' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            'month' => [now()->startOfMonth(), now()->endOfDay()],
            'last_month' => [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()],
            'year' => [now()->startOfYear(), now()->endOfDay()],
            'custom' => [
                Carbon::parse($request->input('date_from', now()->toDateString()))->startOfDay(),
                Carbon::parse($request->input('date_to', now()->toDateString()))->endOfDay(),
            ],
            default => [now()->startOfDay(), now()->endOfDay()],
        };

        $totalSales = round((float) Order::query()
            ->where(Order::realized())
            ->whereBetween('paid_at', [$from, $to])
            ->sum(DB::raw('subtotal - discount')), 0);

        $totalCost = round((float) OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where(Order::realized('orders'))
            ->whereBetween('orders.paid_at', [$from, $to])
            ->sum(DB::raw('order_items.quantity * order_items.buying_price')), 0);

        $totalExpenses = round((float) Expense::whereBetween('expense_date', [$from, $to])->sum('amount'), 0);

        $deliveryCost = Order::totalDeliveryCost($from, $to);
        $profit = $totalSales - $totalCost - $deliveryCost;
        $netProfit = $profit - $totalExpenses;

        $daily = $this->dailyBreakdown($from, $to);

        return $this->pdfAttachment('admin.reports.profit-loss-pdf', compact(
            'from', 'to', 'totalSales', 'totalCost', 'totalExpenses', 'deliveryCost',
            'profit', 'netProfit', 'daily'
        ), 'profit-loss-report.pdf');
    }

    /**
     * Expense Report (money-page parity): full ledger rows plus a summary
     * computed over the FULL filtered set before pagination (§5 shared query).
     */
    private function expenseLedger(Request $request): array
    {
        $query = $this->money->ledger($request);

        $summary = [
            'in' => round((float) (clone $query)->where('direction', MoneyTransaction::DIRECTION_IN)->sum('amount'), 0),
            'out' => round((float) (clone $query)->where('direction', MoneyTransaction::DIRECTION_OUT)->sum('amount'), 0),
            'count' => (clone $query)->count(),
        ];
        $summary['net'] = $summary['in'] - $summary['out'];

        return [$query, $summary];
    }

    public function expense(Request $request)
    {
        [$query, $summary] = $this->expenseLedger($request);

        $transactions = $query->paginate(20)->withQueryString();

        $transactions->getCollection()->transform(function ($t) {
            if ($t->reference_type === Expense::class && $t->reference) {
                $t->reference->load('staff.user');
            }

            return $t;
        });

        return view('admin.reports.expense', [
            'transactions' => $transactions,
            'summary' => $summary,
            'types' => $this->money->ledgerTypes(),
            'categories' => $this->money->ledgerCategories(),
        ]);
    }

    public function expensePdf(Request $request)
    {
        [$query, $summary] = $this->expenseLedger($request);

        $transactions = $query->get();

        foreach ($transactions as $t) {
            if ($t->reference_type === Expense::class && $t->reference) {
                $t->reference->load('staff.user');
            }
        }

        return $this->pdfAttachment('admin.reports.expense-pdf', [
            'transactions' => $transactions,
            'summary' => $summary,
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'typeLabel' => $request->filled('type') && $request->input('type') !== 'all'
                ? MoneyTransaction::labelFor($request->input('type'))
                : null,
            'category' => $request->input('category'),
        ], 'expense-report.pdf');
    }

    public function purchaseSale(Request $request)
    {
        return view('admin.reports.purchase-sale', $this->purchaseSaleData($request));
    }

    public function purchaseSalePdf(Request $request)
    {
        return $this->pdfAttachment('admin.reports.purchase-sale-pdf', $this->purchaseSaleData($request), 'purchase-sale-report.pdf');
    }

    /**
     * Date range + sales / purchase / overall summaries for the
     * Purchase & Sale Report (page + PDF share, §5).
     */
    private function purchaseSaleData(Request $request): array
    {
        $filter = $request->input('age', 'all');

        [$from, $to] = match ($filter) {
            'all' => [$this->allTimeStart(), now()->endOfDay()],
            '7' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            'month' => [now()->startOfMonth(), now()->endOfDay()],
            'last_month' => [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()],
            'year' => [now()->startOfYear(), now()->endOfDay()],
            'custom' => [
                Carbon::parse($request->input('date_from', now()->toDateString()))->startOfDay(),
                Carbon::parse($request->input('date_to', now()->toDateString()))->endOfDay(),
            ],
            default => [now()->startOfDay(), now()->endOfDay()],
        };

        $sales = Order::query()
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('COALESCE(SUM(total), 0) as total_sale, COALESCE(SUM(due_amount), 0) as sale_due')
            ->first();

        $purchases = Purchase::query()
            ->whereBetween('purchase_date', [$from, $to])
            ->selectRaw('COALESCE(SUM(total_amount), 0) as total_purchase, COALESCE(SUM(due_amount), 0) as purchase_due')
            ->first();

        $totalSale = round((float) $sales->total_sale, 0);
        $saleDue = round((float) $sales->sale_due, 0);
        $totalPurchase = round((float) $purchases->total_purchase, 0);
        $purchaseDue = round((float) $purchases->purchase_due, 0);

        return [
            'filter' => $filter,
            'from' => $from,
            'to' => $to,
            'totalSale' => $totalSale,
            'saleDue' => $saleDue,
            'totalPurchase' => $totalPurchase,
            'purchaseDue' => $purchaseDue,
            'saleMinusPurchase' => $totalSale - $totalPurchase,
            'netDue' => $saleDue - $purchaseDue,
        ];
    }

    private function dailyBreakdown(Carbon $from, Carbon $to): Collection
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->endOfDay();

        $salesByDay = Order::query()
            ->where(Order::realized())
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('DATE(paid_at) as day, SUM(subtotal - discount) as total_sales')
            ->groupBy('day')
            ->pluck('total_sales', 'day');

        $costByDay = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where(Order::realized('orders'))
            ->whereBetween('orders.paid_at', [$start, $end])
            ->selectRaw('DATE(orders.paid_at) as day, SUM(order_items.quantity * order_items.buying_price) as total_cost')
            ->groupBy('day')
            ->pluck('total_cost', 'day');

        $expenseByDay = Expense::whereBetween('expense_date', [$start, $end])
            ->selectRaw('expense_date as day, SUM(amount) as total_expense')
            ->groupBy('day')
            ->pluck('total_expense', 'day');

        $deliveryCostByDay = Order::query()
            ->where(Order::realized())
            ->where('is_delivery_free', true)
            ->where('order_type', Order::TYPE_ONLINE)
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('DATE(paid_at) as day, SUM(cod_charge) as delivery_cost')
            ->groupBy('day')
            ->pluck('delivery_cost', 'day');

        $days = collect();
        $current = $start->copy()->startOfDay();
        $last = $end->copy()->startOfDay();

        while ($current <= $last) {
            $key = $current->toDateString();
            $sales = (float) ($salesByDay[$key] ?? 0);
            $cost = (float) ($costByDay[$key] ?? 0);
            $expense = (float) ($expenseByDay[$key] ?? 0);
            $deliveryCost = (float) ($deliveryCostByDay[$key] ?? 0);

            $days->push([
                'date' => $current->format('Y-m-d'),
                'day_name' => $current->format('D'),
                'sales' => $sales,
                'cost' => $cost,
                'expense' => $expense,
                'delivery_cost' => $deliveryCost,
                'profit' => $sales - $cost - $deliveryCost,
                'net_profit' => $sales - $cost - $deliveryCost - $expense,
            ]);

            $current->addDay();
        }

        return $days;
    }

    public function collections(Request $request)
    {
        $filter = $request->input('age', 'all');

        [$from, $to] = match ($filter) {
            'all' => [$this->allTimeStart(), now()->endOfDay()],
            '7' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            'month' => [now()->startOfMonth(), now()->endOfDay()],
            'last_month' => [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()],
            'year' => [now()->startOfYear(), now()->endOfDay()],
            'custom' => [
                Carbon::parse($request->input('date_from', now()->toDateString()))->startOfDay(),
                Carbon::parse($request->input('date_to', now()->toDateString()))->endOfDay(),
            ],
            default => [now()->startOfDay(), now()->endOfDay()],
        };

        // 1. Prepaid online orders (paid at creation, no OrderPayment record)
        $prepaid = Order::where('order_type', Order::TYPE_ONLINE)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->where('payment_status', Order::PAYMENT_PAID)
            ->whereDoesntHave('payments')
            ->whereBetween('created_at', [$from, $to])
            ->select(
                'id',
                'created_at as paid_at',
                'order_number',
                'customer_name',
                'customer_phone',
                'cod_charge as delivery_fee',
                'paid_amount as amount',
                'courier_collected_at'
            );

        // 2. Online orders paid via due collection (OrderPayment records)
        $collected = OrderPayment::query()
            ->join('orders', 'order_payments.order_id', '=', 'orders.id')
            ->where('orders.order_type', Order::TYPE_ONLINE)
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('order_payments.paid_at', [$from, $to])
            ->select(
                'orders.id',
                'order_payments.paid_at',
                'orders.order_number',
                'orders.customer_name',
                'orders.customer_phone',
                'orders.cod_charge as delivery_fee',
                'order_payments.amount',
                'orders.courier_collected_at'
            );

        $collections = $prepaid->unionAll($collected)
            ->orderByDesc('paid_at')
            ->get();

        $totalCollected = round((float) $collections->sum('amount'), 0);
        $totalDeliveryFees = round((float) $collections->sum('delivery_fee'), 0);
        $totalOrders = $collections->count();

        $pendingRows = $collections->whereNull('courier_collected_at');
        $totalPending = round((float) $pendingRows->sum('amount'), 0);
        $pendingOrders = $pendingRows->count();

        $paginatedCollections = $this->paginateCollection($collections, 20);

        return view('admin.reports.collections', compact(
            'filter', 'from', 'to', 'totalCollected', 'totalDeliveryFees', 'totalOrders', 'totalPending', 'pendingOrders', 'paginatedCollections'
        ));
    }

    public function collectionsPdf(Request $request)
    {
        $filter = $request->input('age', 'all');

        [$from, $to] = match ($filter) {
            'all' => [$this->allTimeStart(), now()->endOfDay()],
            '7' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            'month' => [now()->startOfMonth(), now()->endOfDay()],
            'last_month' => [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()],
            'year' => [now()->startOfYear(), now()->endOfDay()],
            'custom' => [
                Carbon::parse($request->input('date_from', now()->toDateString()))->startOfDay(),
                Carbon::parse($request->input('date_to', now()->toDateString()))->endOfDay(),
            ],
            default => [now()->startOfDay(), now()->endOfDay()],
        };

        $prepaid = Order::where('order_type', Order::TYPE_ONLINE)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->where('payment_status', Order::PAYMENT_PAID)
            ->whereDoesntHave('payments')
            ->whereBetween('created_at', [$from, $to])
            ->select(
                'created_at as paid_at',
                'order_number',
                'customer_name',
                'customer_phone',
                'cod_charge as delivery_fee',
                'paid_amount as amount',
                'courier_collected_at'
            );

        $collected = OrderPayment::query()
            ->join('orders', 'order_payments.order_id', '=', 'orders.id')
            ->where('orders.order_type', Order::TYPE_ONLINE)
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('order_payments.paid_at', [$from, $to])
            ->select(
                'order_payments.paid_at',
                'orders.order_number',
                'orders.customer_name',
                'orders.customer_phone',
                'orders.cod_charge as delivery_fee',
                'order_payments.amount',
                'orders.courier_collected_at'
            );

        $collections = $prepaid->unionAll($collected)
            ->orderByDesc('paid_at')
            ->get();

        $totalCollected = round((float) $collections->sum('amount'), 0);
        $totalDeliveryFees = round((float) $collections->sum('delivery_fee'), 0);
        $totalOrders = $collections->count();

        return $this->pdfAttachment('admin.reports.collections-pdf', compact(
            'from', 'to', 'totalCollected', 'totalDeliveryFees', 'totalOrders', 'collections'
        ), 'online-collections.pdf');
    }

    /**
     * "Mark as Collect" from the Collections page: flags the posted order ids
     * (courier_collected_at) so their rows show a plain ✓ in Order #. Purely
     * visual — no money moves; outstanding dues stay with Collect Cash.
     */
    public function courierCollect(CourierCollectionRequest $request)
    {
        if (app(MonthlyClosingService::class)->isPeriodLocked(today())) {
            return back()->with('error', 'This month is closed. Reopen it to make changes.');
        }

        $ids = array_values(array_unique($request->validated()['order_ids']));

        Order::whereIn('id', $ids)->update(['courier_collected_at' => now()]);

        return back()->with(
            'success',
            count($ids).' order'.(count($ids) === 1 ? '' : 's').' marked as collected'
        );
    }
}
