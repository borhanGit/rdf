<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class HomeController extends Controller
{
    public function index()
    {
        return view('home');
    }

    public static function buildHeroSlides(): array
    {
        $saved = json_decode(setting('hero_slides', '[]'), true) ?: [];

        if (count($saved)) {
            return array_map(fn ($slide) => [
                'image' => ! empty($slide['image']) ? optional(Media::find($slide['image']))->getUrl() : null,
                'url' => $slide['url'] ?? '',
                'name' => $slide['name'] ?? '',
                'subtitle' => $slide['subtitle'] ?? '',
                'background' => 'bg-gradient-to-tr from-slate-900 via-slate-800 to-slate-700',
            ], $saved);
        }

        return [
            [
                'image' => null,
                'url' => route('shop.index'),
                'name' => '',
                'subtitle' => '',
                'background' => 'bg-gradient-to-tr from-slate-900 via-slate-800 to-slate-700',
            ],
        ];
    }

    public function shop(Request $request)
    {
        $query = Product::active()->online()->categoryActive()->with('category');

        $this->applyProductFilters($query, $request);

        $activeCategoryIds = $request->filled('q')
            ? Category::where('is_active', true)
                ->where('name', trim((string) $request->input('q')))
                ->pluck('id')
                ->all()
            : [];

        $products = $query->paginate(12)->withQueryString();
        $categories = Category::topLevel()->active()->with('activeChildren')->orderBy('id')->get();

        return view('shop', compact('products', 'categories', 'activeCategoryIds'));
    }

    public function category(Request $request, string $slug)
    {
        $category = Category::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $categoryIds = $category->descendantAndSelfIds();

        $query = Product::active()
            ->online()
            ->categoryActive()
            ->whereIn('category_id', $categoryIds)
            ->with('category');

        $this->applyProductFilters($query, $request);

        return view('shop', [
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => Category::topLevel()->active()->with('activeChildren')->orderBy('id')->get(),
            'activeCategory' => $category,
            'activeCategoryIds' => [$category->id],
            'title' => $category->name,
        ]);
    }

    private function applyProductFilters($query, Request $request): void
    {
        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->input('category'));
        }

        if ($request->filled('min_price')) {
            $request->validate(['min_price' => ['numeric', 'min:0', 'max:999999999']]);
            $query->where('price', '>=', $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $request->validate(['max_price' => ['numeric', 'min:0', 'max:999999999']]);
            $query->where('price', '<=', $request->input('max_price'));
        }

        if ($request->input('in_stock') === '1') {
            $query->inStock();
        }

        switch ($request->input('sort')) {
            case 'price_asc':
                $query->orderByRaw('COALESCE(sale_price, price) ASC');
                break;
            case 'price_desc':
                $query->orderByRaw('COALESCE(sale_price, price) DESC');
                break;
            case 'oldest':
                $query->oldest();
                break;
            default:
                $query->latest();
        }
    }
}
