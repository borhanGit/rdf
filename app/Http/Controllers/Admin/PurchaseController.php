<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseStoreRequest;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Rules\WholeNumber;
use App\Services\MonthlyClosingService;
use App\Services\OrderService;
use App\Services\PurchaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PurchaseController extends Controller
{
    public function __construct(
        protected PurchaseService $purchases,
        protected MonthlyClosingService $closings,
        protected OrderService $orders,
    ) {
        $this->middleware(['permission:view_purchases'])->only(['index', 'show']);
        $this->middleware(['permission:create_purchases'])->only(['create', 'store']);
        $this->middleware(['permission:pay_purchases'])->only(['pay']);
    }

    public function index(Request $request)
    {
        $query = Purchase::with('supplier')->latest();

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->input('supplier_id'));
        }

        if ($request->filled('payment_status') && $request->input('payment_status') !== 'all') {
            $query->where('payment_status', $request->input('payment_status'));
        }

        if ($request->filled('search')) {
            $term = $request->input('search');
            $query->where(function ($q) use ($term) {
                $q->where('purchase_number', 'like', "%{$term}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$term}%"));
            });
        }

        $purchases = $query->paginate(15)->withQueryString();

        // Inline search (admin list pages): return only the results partial.
        if ($request->ajax()) {
            return view('admin.purchases._results', compact('purchases'));
        }

        return view('admin.purchases.index', [
            'purchases' => $purchases,
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'totalPayable' => (float) Purchase::where('due_amount', '>', 0)->sum('due_amount'),
        ]);
    }

    public function create()
    {
        return view('admin.purchases.create', [
            'products' => $this->gridProducts(),
            'categories' => $this->gridCategories(),
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name', 'phone', 'address']),
        ]);
    }

    public function store(PurchaseStoreRequest $request)
    {
        $validated = $request->validated();
        $date = ($validated['purchase_date'] ?? null) ? Carbon::parse($validated['purchase_date']) : today();
        $type = $validated['type'] ?? Purchase::TYPE_NORMAL;

        if ($this->closings->isPeriodLocked($date)) {
            return back()->withErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        }

        $items = [];

        if ($type === Purchase::TYPE_CUSTOM) {
            foreach ($validated['items'] as $line) {
                $items[] = [
                    'product' => null,
                    'product_stock' => null,
                    'product_name' => $line['product_name'] ?? 'Unknown item',
                    'quantity' => (float) $line['quantity'],
                    'unit' => $line['unit'] ?? null,
                    'unit_cost' => (float) $line['unit_cost'],
                ];
            }
        } else {
            $products = Product::with('variations')
                ->whereIn('id', collect($validated['items'])->pluck('product_id'))
                ->get()
                ->keyBy('id');

            foreach ($validated['items'] as $line) {
                $product = $products[(int) $line['product_id']] ?? null;
                if (! $product) {
                    continue;
                }

                $variation = ($line['product_stock_id'] ?? null)
                    ? $product->variations->firstWhere('id', (int) $line['product_stock_id'])
                    : null;

                $items[] = [
                    'product' => $product,
                    'product_stock' => $variation,
                    'quantity' => (float) $line['quantity'],
                    'unit' => $line['unit'] ?? null,
                    'unit_cost' => (float) $line['unit_cost'],
                ];
            }
        }

        if (empty($items)) {
            $errorMsg = $type === Purchase::TYPE_CUSTOM
                ? 'Add at least one item to the purchase.'
                : 'Add at least one product to the purchase.';

            return back()->withErrors(['message' => $errorMsg]);
        }

        $purchase = $this->purchases->createFromItems(
            $validated['supplier_id'] ?? null,
            $items,
            (float) ($validated['paid_amount'] ?? 0),
            $date,
            $validated['note'] ?? null,
            $type
        );

        return redirect()->route('admin.purchases.show', $purchase)
            ->with('success', "Purchase {$purchase->purchase_number} recorded.");
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['items.product', 'supplier', 'moneyTransactions']);

        return view('admin.purchases.show', compact('purchase'));
    }

    public function pay(Request $request, Purchase $purchase)
    {
        if (! $purchase->hasDue()) {
            return back()->withErrors(['message' => 'This purchase has no outstanding due balance.']);
        }

        if ($this->closings->isPeriodLocked($purchase->purchase_date?->copy()->startOfDay() ?? today())) {
            return back()->withErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.(float) $purchase->due_amount, new WholeNumber],
            'date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $this->purchases->paySupplier(
            $purchase,
            (float) $validated['amount'],
            ($validated['date'] ?? null) ? Carbon::parse($validated['date']) : today(),
            $validated['note'] ?? null
        );

        return back()->with('success', 'Supplier payment recorded.');
    }

    // ─── Product grid (visual reuse of the Quick Sell grid, §14.1) ───

    private function gridProducts()
    {
        return Product::active()
            ->with(['category', 'variations'])
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'price' => $p->price,
                'sale_price' => $p->sale_price,
                'effective_price' => $p->effective_price,
                'unit_type' => $p->unit_type,
                'unit' => $p->unit,
                'stock_qty' => (float) $p->stock_qty,
                'track_stock' => $p->track_stock,
                'variant_product' => $p->variant_product,
                'is_active' => $p->is_active,
                'image' => $p->image,
                'buying_price' => $p->buying_price,
                'low_stock_threshold' => $p->low_stock_threshold,
                'category' => $p->category ? ['id' => $p->category->id, 'name' => $p->category->name] : null,
                'variations' => $p->variations->map(fn (ProductStock $v) => [
                    'id' => $v->id,
                    'variant' => $v->variant,
                    'sku' => $v->sku,
                    'qty' => (float) $v->qty,
                    'buying_price' => $v->buying_price,
                    'effective_price' => $v->effective_price,
                ])->toArray(),
            ])
            ->values();
    }

    private function gridCategories()
    {
        return Product::active()
            ->with('category')
            ->get()
            ->pluck('category')
            ->filter()
            ->unique('id')
            ->values();
    }
}
