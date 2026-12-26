<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryStoreRequest;
use App\Http\Requests\CategoryUpdateRequest;
use App\Models\Category;
use App\Services\SkuBarcodeService;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function __construct(
        protected SkuBarcodeService $skuBarcode,
    ) {
        $this->middleware(['permission:view_products'])->only(['index']);
        $this->middleware(['permission:create_products'])->only(['create', 'store']);
        $this->middleware(['permission:edit_products'])->only(['edit', 'update']);
        $this->middleware(['permission:delete_products'])->only(['destroy']);
    }

    public function index()
    {
        $categories = Category::withCount('products')->latest()->paginate(15);

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.form');
    }

    public function store(CategoryStoreRequest $request)
    {
        $validated = $request->validated();

        $category = Category::create([
            'name' => $validated['name'],
            'code' => strtoupper($validated['code'] ?? $this->skuBarcode->generateCodeFromName($validated['name'])),
            'slug' => $this->makeSlug($validated['name']),
            'media_id' => $request->hasFile('image') ? null : ($validated['media_id'] ?? null),
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
            'is_curated' => $request->boolean('is_curated'),
        ]);

        if ($request->hasFile('image')) {
            $category->addMediaFromRequest('image')->toMediaCollection('image');
        }

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category created.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(CategoryUpdateRequest $request, Category $category)
    {
        $validated = $request->validated();

        $category->update([
            'name' => $validated['name'],
            'code' => strtoupper($validated['code'] ?? $this->skuBarcode->generateCodeFromName($validated['name'])),
            'slug' => $this->makeSlug($validated['name'], $category->id),
            'media_id' => $request->hasFile('image')
                ? null
                : ($request->filled('media_id') ? $validated['media_id'] : $category->media_id),
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
            'is_curated' => $request->boolean('is_curated'),
        ]);

        if ($request->hasFile('image')) {
            $category->clearMediaCollection('image');
            $category->addMediaFromRequest('image')->toMediaCollection('image');
        } elseif ($request->filled('media_id')) {
            $category->clearMediaCollection('image');
        }

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->withErrors(['message' => 'Cannot delete a category that has products.']);
        }

        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    protected function makeSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (Category::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
