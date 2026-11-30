<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockAdjustmentRequest;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:view_inventory'])->only(['index', 'export']);
        $this->middleware(['permission:update_inventory'])->only(['update', 'adjust']);
    }

    public function index(Request $request)
    {
        // Effective stock for a product: real variation sum for variant products,
        // otherwise the parent's stock_qty. Used so the low/out/in filters and the
        // summary counts behave correctly for variant products (whose stock_qty is
        // always 0 while the real stock lives in the variations table).
        $stockSql = 'CASE WHEN variant_product = 1 THEN (SELECT COALESCE(SUM(qty), 0) FROM product_stocks WHERE product_stocks.product_id = products.id) ELSE stock_qty END';

        $query = Product::with(['category', 'variations'])->where('track_stock', true);

        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        if ($request->filled('stock')) {
            switch ($request->input('stock')) {
                case 'low':
                    $query->whereRaw("({$stockSql}) <= low_stock_threshold")->whereRaw("({$stockSql}) > 0");
                    break;
                case 'out':
                    $query->whereRaw("({$stockSql}) <= 0");
                    break;
                case 'in':
                    $query->whereRaw("({$stockSql}) > 0");
                    break;
            }
        }

        $products = $query->paginate(20)->withQueryString();

        // Inline search (admin list pages): return only the results partial
        // (it computes its own $inventoryJs for the modal data script).
        if ($request->ajax()) {
            return view('admin.inventory._results', compact('products'));
        }

        $summary = [
            'total' => Product::where('track_stock', true)->count(),
            'low' => Product::where('track_stock', true)
                ->whereRaw("({$stockSql}) <= low_stock_threshold")
                ->whereRaw("({$stockSql}) > 0")
                ->count(),
            'out' => Product::where('track_stock', true)->whereRaw("({$stockSql}) <= 0")->count(),
            'value' => Product::sum('price'),
        ];

        return view('admin.inventory.index', compact('products', 'summary'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'stock_qty' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'low_stock_threshold' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'variation_qty_*' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ]);

        // Stock writes go through the service mutator (§5 reuse) — same path
        // as sales/cancellations, with track_stock respected and clamping.
        $stockService = app(OrderService::class);

        if ($product->variant_product) {
            foreach ($product->variations as $variation) {
                $qty = $request->input("variation_qty_{$variation->id}");
                if ($qty !== null) {
                    $stockService->setStock($product, (float) $qty, $variation);
                }
            }
        } else {
            if ($validated['stock_qty'] !== null) {
                $stockService->setStock($product, (float) $validated['stock_qty']);
            }

            $product->update([
                'low_stock_threshold' => $validated['low_stock_threshold'],
            ]);
        }

        return back()->with('success', "Stock updated for {$product->name}.");
    }

    public function adjust(StockAdjustmentRequest $request, Product $product)
    {
        $validated = $request->validated();

        if ($product->variant_product) {
            return back()->withErrors(['message' => 'Use the variation quantities to adjust stock.']);
        }

        $product->stock_qty = max(0, $product->stock_qty + $validated['adjustment']);
        $product->save();

        return back()->with('success', "Stock adjusted for {$product->name}.");
    }

    public function export(Request $request)
    {
        $query = Product::with('category')->where('track_stock', true);

        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        $products = $query->orderBy('name')->get();

        $headers = ['Content-type' => 'text/csv', 'Content-Disposition' => 'attachment; filename=inventory.csv', 'Pragma' => 'no-cache', 'Expires' => '0'];

        $callback = function () use ($products) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['SKU', 'Name', 'Category', 'Unit Type', 'Unit', 'Stock Qty', 'Low Threshold', 'Status']);
            foreach ($products as $p) {
                fputcsv($file, [
                    $p->sku,
                    $p->name,
                    $p->category?->name,
                    $p->unit_type,
                    $p->unit ?? 'pcs',
                    $p->totalStock(),
                    $p->low_stock_threshold,
                    $this->status($p),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    protected function status(Product $product): string
    {
        if ($product->variant_product) {
            return $product->isOutOfStock() ? 'Out of Stock' : ($product->isLowStock() ? 'Low Stock' : 'In Stock');
        }

        return $product->stock_qty <= 0 ? 'Out of Stock' : ($product->totalStock() <= $product->low_stock_threshold ? 'Low Stock' : 'In Stock');
    }
}
