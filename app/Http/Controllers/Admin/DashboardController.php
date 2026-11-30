<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use App\Services\MoneyService;
use App\Services\MonthlyClosingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(protected MoneyService $money, protected MonthlyClosingService $closings)
    {
        // No permission middleware here: users without view_dashboard get the
        // dashboard page with blank content (proofsell parity) instead of 403.
    }

    public function index()
    {
        if (! auth()->user()->can('view_dashboard')) {
            return view('admin.dashboard.index', ['restricted' => true]);
        }

        // Effective stock mirrors InventoryController::index(): real variation sum
        // for variant products, otherwise the parent's stock_qty. Keeps the
        // dashboard's inventory counts consistent with the Stock Management page.
        $stockSql = 'CASE WHEN variant_product = 1 THEN (SELECT COALESCE(SUM(qty), 0) FROM product_stocks WHERE product_stocks.product_id = products.id) ELSE stock_qty END';

        $stats = [
            // TODAY
            'today_profit' => $this->todayProfit(),
            'today_due' => $this->todayDue(),
            'available_cash' => $this->money->availableCash(),
            'today_cash_in' => $this->money->todayIn(),
            'today_cash_out' => $this->money->todayOut(),
            // THIS MONTH
            'monthly_sales' => $this->monthlySales(),
            'total_payables' => (float) Purchase::where('due_amount', '>', 0)->sum('due_amount'),
            'estimated_profit' => $this->latestEstimatedProfit(),
            'monthly_due' => $this->monthlyDue(),
            // Secondary panels
            'total_products' => Product::where('track_stock', true)->count(),
            'low_stock' => Product::where('track_stock', true)
                ->whereRaw("({$stockSql}) <= low_stock_threshold")
                ->whereRaw("({$stockSql}) > 0")
                ->count(),
            'out_of_stock' => Product::where('track_stock', true)
                ->whereRaw("({$stockSql}) <= 0")
                ->count(),
            'top_sellers' => $this->topSellersLast7Days(),
            'last7_sales' => $this->last7DaysSales(),
        ];

        $recentOrders = Order::with('items')->latest()->take(8)->get();
        $latestOrders = Order::with('items')->latest()->take(5)->get();

        return view('admin.dashboard.index', compact('stats', 'recentOrders', 'latestOrders') + ['restricted' => false]);
    }

    protected function todayProfit(): float
    {
        // Profit = net revenue (line_total minus its allocated share of the
        // order discount) - cost (quantity * buying_price).
        //
        // Business Rule §1.5.2: Estimated Profit = Actual Sale Price (after
        // discount) - Buying/Cost Price. The order discount lives on
        // orders.discount, so each line carries its proportional share:
        //   line_revenue = line_total * (subtotal - discount) / subtotal
        // NULLIF guards fully-comped orders (subtotal = 0 → no revenue).
        //
        // Buying price is snapshotted on order_items at time of sale so
        // price changes never affect historical profit calculations.
        // COD charge is a pass-through when collected from customer.
        // When delivery is free, the business absorbs the courier cost.
        $today = Carbon::today();

        $productProfit = (float) OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereDate('orders.paid_at', $today)
            ->where(Order::realized('orders'))
            ->sum(DB::raw(<<<'SQL'
              (order_items.line_total * COALESCE(
                  1 - COALESCE(orders.discount, 0) / NULLIF(orders.subtotal, 0), 0))
              - (order_items.quantity * order_items.buying_price)
              SQL));

        $deliveryCost = Order::totalDeliveryCost($today->copy()->startOfDay(), $today->copy()->endOfDay());

        return $productProfit - $deliveryCost;
    }

    protected function todayDue(): float
    {
        $today = Carbon::today();

        return (float) Order::whereDate('created_at', $today)
            ->where('order_type', Order::TYPE_POS)
            ->where('due_amount', '>', 0)
            ->sum('due_amount');
    }

    protected function monthlySales(): float
    {
        $monthStart = Carbon::now()->startOfMonth();

        // Unified realized-sales rule (see Order::realized()): fully settled
        // orders only, dated by paid_at — matches MonthlyClosingService so
        // the owner never sees two different "sales" numbers.
        return (float) Order::where(Order::realized())
            ->where('paid_at', '>=', $monthStart)->sum(DB::raw('subtotal - discount'));
    }

    protected function monthlyDue(): float
    {
        $monthStart = Carbon::now()->startOfMonth();

        return (float) Order::where('order_type', Order::TYPE_POS)
            ->where('due_amount', '>', 0)
            ->where('created_at', '>=', $monthStart)
            ->sum('due_amount');
    }

    protected function latestEstimatedProfit(): float
    {
        return $this->closings->liveEstimatedProfit();
    }

    /**
     * Realized sales total per day for the last 7 calendar days (today + 6 prior),
     * using the same realized-sales definition as monthlySales()/MonthlyClosingService.
     */
    protected function last7DaysSales(): array
    {
        $start = Carbon::today()->subDays(6)->startOfDay();

        $rows = Order::where(Order::realized())
            ->where('paid_at', '>=', $start)
            ->selectRaw('SUM(subtotal - discount) as revenue, DATE(paid_at) as day')
            ->groupBy('day')
            ->pluck('revenue', 'day');

        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $key = $date->toDateString();
            $days[] = [
                'label' => $date->format('D'),
                'date' => $date->format('M d'),
                'total' => $rows[$key] ?? 0.0,
            ];
        }

        return $days;
    }

    protected function topSellersLast7Days()
    {
        $since = Carbon::today()->subDays(6)->startOfDay();

        $sellers = DB::table('order_items as oi')
            ->join('orders as o', 'oi.order_id', '=', 'o.id')
            ->join('products as p', 'oi.product_id', '=', 'p.id')
            ->whereBetween('o.paid_at', [$since, Carbon::now()])
            ->where(Order::realized('o'))
            ->groupBy('oi.product_id', 'p.id', 'p.name', 'p.sku')
            ->orderByRaw('COUNT(oi.id) DESC')
            ->orderByRaw('SUM(oi.quantity) DESC')
            ->select([
                'p.id as product_id',
                'p.name as product_name',
                'p.sku as product_sku',
                DB::raw('COUNT(oi.id) as total_qty'),
                DB::raw('SUM(oi.line_total) as total_revenue'),
            ])
            ->limit(5)
            ->get();

        $products = Product::with('media')
            ->whereIn('id', $sellers->pluck('product_id'))
            ->get()
            ->keyBy('id');

        return $sellers->each(function ($item) use ($products) {
            $item->product_image = $products[$item->product_id]?->image;
            $item->total_qty = (int) $item->total_qty;
            $item->total_revenue = (float) $item->total_revenue;
        });
    }

    public function search(Request $request)
    {
        $term = $request->input('q', '');

        if (strlen($term) < 2) {
            return response()->json([]);
        }

        $results = collect();
        $user = $request->user();

        // Search products — only for users who may see the catalog.
        if ($user->can('view_products')) {
            Product::where('name', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%")
                ->limit(5)
                ->get()
                ->each(function ($product) use ($results) {
                    $results->push([
                        'type' => 'product',
                        'title' => $product->name.($product->sku ? " ({$product->sku})" : ''),
                        'url' => route('admin.products.edit', $product->id),
                    ]);
                });
        }

        // Search orders — only for users who may see orders.
        if ($user->can('view_orders')) {
            Order::where('id', 'like', "%{$term}%")
                ->orWhere('customer_name', 'like', "%{$term}%")
                ->limit(5)
                ->get()
                ->each(function ($order) use ($results) {
                    $results->push([
                        'type' => 'order',
                        'title' => '#ORD-'.str_pad($order->id, 5, '0', STR_PAD_LEFT).($order->customer_name ? " — {$order->customer_name}" : ''),
                        'url' => route('admin.orders.show', $order->id),
                    ]);
                });
        }

        // Search customers — only for users who may see customers.
        if ($user->can('view_customers')) {
            User::where('is_admin', false)
                ->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");
                })
                ->limit(5)
                ->get()
                ->each(function ($customer) use ($results) {
                    $results->push([
                        'type' => 'customer',
                        'title' => $customer->name.($customer->phone ? " ({$customer->phone})" : ''),
                        'url' => route('admin.customers.show', $customer->id),
                    ]);
                });
        }

        return response()->json($results->values()->all());
    }
}
