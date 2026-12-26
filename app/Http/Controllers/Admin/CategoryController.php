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
        $categories = Category::with('parent')
            ->withCount(['products', 'children'])
            ->orderByRaw('COALESCE(parent_id, id), parent_id IS NOT NULL, name')
            ->paginate(20);

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        $parentCategories = Category::topLevel()->orderBy('name')->get();

        return view('admin.categories.form', compact('parentCategories'));
    }

    public function store(CategoryStoreRequest $request)
    {
        $validated = $request->validated();

        $category = Category::create([
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => $validated['name'],
            'code' => strtoupper(! empty($validated['code']) ? $validated['code'] : $this->skuBarcode->generateUniqueCategoryCode($validated['name'])),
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
        $parentCategories = Category::topLevel()
            ->where('id', '!=', $category->id)
            ->orderBy('name')
            ->get();

        return view('admin.categories.form', compact('category', 'parentCategories'));
    }

    public function update(CategoryUpdateRequest $request, Category $category)
    {
        $validated = $request->validated();

        $category->update([
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => $validated['name'],
            'code' => strtoupper(! empty($validated['code']) ? $validated['code'] : $this->skuBarcode->generateUniqueCategoryCode($validated['name'], $category->id)),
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
        if ($category->children()->exists()) {
            return back()->withErrors(['message' => 'Cannot delete a category that has sub-categories.']);
        }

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
