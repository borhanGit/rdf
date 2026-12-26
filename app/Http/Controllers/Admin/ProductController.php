<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\Product;
use App\Rules\WholeNumber;
use App\Services\ProductStockService;
use App\Services\SkuBarcodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __construct(
        protected ProductStockService $stockService,
        protected SkuBarcodeService $skuBarcode,
    ) {
        $this->middleware(['permission:view_products'])->only(['index']);
        $this->middleware(['permission:create_products'])->only(['create', 'store']);
        $this->middleware(['permission:edit_products'])->only(['edit', 'update', 'toggleActive', 'toggleOnline', 'toggleTodaysDeal', 'label']);
        $this->middleware(['permission:delete_products'])->only(['destroy', 'bulkDelete', 'deleteMedia']);
    }

    public function index(Request $request)
    {
        $query = Product::with('category', 'variations')->latest();

        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->input('category'));
        }

        if ($request->filled('status')) {
            match ($request->input('status')) {
                'active' => $query->where('is_active', true),
                'inactive' => $query->where('is_active', false),
                'online' => $query->where('online', true),
                'offline' => $query->where('online', false),
                default => null,
            };
        }

        if ($request->input('stock') === 'low') {
            $query->where(function ($q) {
                $q->where('variant_product', false)
                    ->where('track_stock', true)
                    ->whereColumn('stock_qty', '<=', 'low_stock_threshold');
            })->orWhere(function ($q) {
                $q->where('variant_product', true)
                    ->whereHas('variations', function ($sq) {
                        $sq->whereColumn('qty', '<=', 'products.low_stock_threshold');
                    });
            });
        }

        if ($request->input('stock') === 'out') {
            $query->where(function ($q) {
                $q->where('variant_product', false)
                    ->where('track_stock', true)
                    ->where('stock_qty', '<=', 0);
            })->orWhere(function ($q) {
                $q->where('variant_product', true)
                    ->whereDoesntHave('variations', function ($sq) {
                        $sq->where('qty', '>', 0);
                    });
            });
        }

        // ProofSell-style sort: "column,direction" (e.g. num_of_sale,desc)
        if ($request->filled('sort')) {
            [$col, $dir] = array_pad(explode(',', $request->input('sort')), 2, 'desc');
            $dir = in_array($dir, ['asc', 'desc']) ? $dir : 'desc';

            if (in_array($col, ['num_of_sale', 'price'])) {
                $query->orderBy($col, $dir);
            }
        }

        $products = $query->paginate(15)->withQueryString();

        // Inline search (admin list pages): return only the results partial.
        if ($request->ajax()) {
            return view('admin.products._results', compact('products'));
        }

        $categories = Category::where('is_active', true)->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        return view('admin.products.create', [
            'categories' => Category::where('is_active', true)->get(),
            'attributes' => Attribute::where('is_active', true)->with('values')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateProduct($request);

        $category = Category::findOrFail($validated['category_id']);
        $validated['sku'] = $this->skuBarcode->generateProductSku($category);
        $validated['barcode'] = $this->skuBarcode->generateProductBarcode();

        $product = Product::create([
            ...$validated,
            'slug' => $this->makeSlug($request->input('name')),
        ]);

        $this->stockService->store($product, $request);
        $this->saveGallery($product, $request);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product created successfully.');
    }

    public function edit(Product $product)
    {
        $existingVariationsJson = $product->variations->mapWithKeys(fn ($v) => [
            $v->variant => [
                'sku' => $v->sku,
                'price' => $v->price,
                'sale_price' => $v->sale_price,
                'buying_price' => $v->buying_price,
                'qty' => $v->qty,
                'image' => $v->image,
            ],
        ])->toJson();

        $preset = [
            'isVariant' => $product->variant_product,
            'enabled' => collect($product->choice_options ?: [])->pluck('attribute_id')->all(),
            'selected' => [],
        ];

        foreach ($product->choice_options ?: [] as $choice) {
            $preset['selected'][$choice['attribute_id']] = $choice['values'] ?? [];
        }

        if ($product->variant_product && ! empty($product->colors)) {
            $colorAttr = Attribute::with('values')
                ->get()
                ->first(fn ($a) => $a->values->pluck('color_code')->filter()->isNotEmpty());

            if ($colorAttr) {
                $preset['selected'][$colorAttr->id] = $product->colors;
                if (! in_array($colorAttr->id, $preset['enabled'])) {
                    $preset['enabled'][] = $colorAttr->id;
                }
            }
        }

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::where('is_active', true)->get(),
            'attributes' => Attribute::where('is_active', true)->with('values')->get(),
            'existingVariationsJson' => $existingVariationsJson,
            'variationPresetJson' => json_encode($preset),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $this->validateProduct($request, $product);

        $product->update([
            ...$validated,
            'slug' => $this->makeSlug($request->input('name'), $product->id),
        ]);

        $this->stockService->store($product, $request);
        $this->saveGallery($product, $request);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return back()->with('success', 'Product deleted.');
    }

    public function toggleActive(Request $request, Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'status' => $product->is_active]);
        }

        return back()->with('success', 'Product status updated.');
    }

    public function toggleOnline(Request $request, Product $product)
    {
        $product->update(['online' => ! $product->online]);

        return response()->json(['success' => true, 'status' => $product->online]);
    }

    public function toggleTodaysDeal(Request $request, Product $product)
    {
        $product->update(['todays_deal' => ! $product->todays_deal]);

        return response()->json(['success' => true, 'status' => $product->todays_deal]);
    }

    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:products,id'],
        ]);

        Product::whereIn('id', $validated['ids'])->delete();

        return response()->json(['success' => true, 'message' => 'Selected products deleted successfully.']);
    }

    public function label(Product $product)
    {
        $labels = $this->skuBarcode->generateLabelData($product);

        $pdf = \PDF::loadView('admin.products.label', compact('labels'), [], [
            'format' => [50, 30],
            'margin_left' => 1,
            'margin_right' => 1,
            'margin_top' => 1,
            'margin_bottom' => 1,
            'instanceConfigurator' => function ($mpdf) {
                $mpdf->useSubstitutions = true;
                $mpdf->backupSubsFont = ['dejavusanscondensed'];
                $mpdf->autoScriptToLang = true;
                $mpdf->autoLangToFont = true;
            },
        ]);

        return response($pdf->output())
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="label-'.$product->slug.'.pdf"');
    }

    protected function validateProduct(Request $request, ?Product $product = null): array
    {
        // Detect variant status before validation
        $colors = $request->input('colors', []) ?: [];
        $choiceOptions = [];

        foreach ($request->all() as $key => $values) {
            if (preg_match('/^choice_options_(\d+)$/', $key, $m) && is_array($values)) {
                $filtered = collect($values)->filter()->values();
                if ($filtered->isNotEmpty()) {
                    $choiceOptions[] = [
                        'attribute_id' => (int) $m[1],
                        'values' => $filtered->all(),
                    ];
                }
            }
        }

        $isVariant = $request->boolean('variant_product')
            && (count($colors) > 0 || count($choiceOptions) > 0);

        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'price' => [$isVariant ? 'nullable' : 'required', 'numeric', 'min:1', new WholeNumber],
            'sale_price' => ['nullable', 'numeric', 'min:0', new WholeNumber],
            'buying_price' => [$isVariant ? 'nullable' : 'required', 'numeric', 'min:1', new WholeNumber],
            'unit_type' => ['sometimes', 'in:count,weight,volume'],
            'unit' => ['nullable', 'string', 'max:10'],
            'stock_qty' => ['nullable', 'numeric', 'min:0'],
            'low_stock_threshold' => ['nullable', 'numeric', 'min:0'],
            'track_stock' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['track_stock'] = $request->boolean('track_stock');
        $data['is_active'] = $request->boolean('is_active');

        $data['variant_product'] = $isVariant;
        $data['price'] = (float) ($data['price'] ?? 0);
        $data['sale_price'] = $request->input('sale_price') ? (float) $request->input('sale_price') : null;
        $data['buying_price'] = (float) ($data['buying_price'] ?? 0);
        $data['unit_type'] = $data['unit_type'] ?? 'count';
        $data['unit'] = $this->resolveUnit($data['unit_type'], $data['unit'] ?? null);
        $data['stock_qty'] = $isVariant ? 0 : (float) ($data['stock_qty'] ?? 0);

        if ($isVariant) {
            $data['attributes'] = collect($choiceOptions)->pluck('attribute_id')->all();
            $data['choice_options'] = $choiceOptions;
            $data['colors'] = $colors;
        } else {
            $data['attributes'] = null;
            $data['choice_options'] = null;
            $data['colors'] = null;
        }

        return $data;
    }

    protected function resolveUnit(string $unitType, ?string $unit): string
    {
        $defaults = [
            'count' => 'pcs',
            'weight' => 'kg',
            'volume' => 'ltr',
        ];

        $allowed = [
            'count' => ['pcs'],
            'weight' => ['g', 'kg'],
            'volume' => ['ml', 'ltr'],
        ];

        if ($unit && in_array($unit, $allowed[$unitType] ?? [])) {
            return $unit;
        }

        return $defaults[$unitType] ?? 'pcs';
    }

    protected function makeSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (Product::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    protected function saveGallery(Product $product, Request $request): void
    {
        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $image) {
                $product->addMedia($image)->toMediaCollection('gallery');
            }
        }

        if ($request->has('reused_media_ids')) {
            $reusedIds = collect($request->input('reused_media_ids', []))
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $id > 0)
                ->unique()
                ->values()
                ->all();

            $validIds = $reusedIds !== []
                ? \Spatie\MediaLibrary\MediaCollections\Models\Media::whereIn('id', $reusedIds)->pluck('id')->all()
                : [];

            $existing = $product->reused_media_ids ?? [];
            $merged = array_values(array_unique(array_merge($existing, $validIds)));
            $product->update(['reused_media_ids' => $merged ?: null]);
        }
    }

    public function deleteMedia(Product $product, string $mediaId)
    {
        $media = $product->getMedia('gallery')->firstWhere('id', $mediaId);

        if ($media) {
            $media->delete();
        } else {
            $remaining = array_values(array_filter(
                $product->reused_media_ids ?? [],
                fn ($id) => (int) $id !== (int) $mediaId
            ));
            $product->update(['reused_media_ids' => $remaining ?: null]);
        }

        return back()->with('success', 'Image removed.');
    }
}
