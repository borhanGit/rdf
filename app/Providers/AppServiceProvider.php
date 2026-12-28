<?php

namespace App\Providers;

use App\Http\Controllers\HomeController;
use App\Models\Category;
use App\Models\Product;
use App\Observers\CategoryObserver;
use App\Observers\ProductObserver;
use App\Services\FacebookReelsService;
use App\Services\SettingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.url') && str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Product::observe(ProductObserver::class);
        Category::observe(CategoryObserver::class);

        // The storefront home body is reused by the home route AND the auth
        // modal pages (login/register open over the live storefront). Provide
        // its required data here so both routes render without duplication.
        View::composer('partials.storefront-home', function ($view) {
            $data = $this->getHomepageData();
            $data['fbReels'] = app(FacebookReelsService::class)->getReels();
            $view->with($data);
        });
    }

    private function getHomepageData(): array
    {
        return Cache::remember('homepage_v2', 900, fn () => $this->buildHomepageData());
    }

    private function buildHomepageData(): array
    {
        $featuredCategories = Category::where('is_featured', true)
            ->where('is_active', true)
            ->take(6)
            ->withCount('products')
            ->with('media')
            ->get();

        $bestSellers = Product::active()->online()->categoryActive()
            ->orderByDesc('num_of_sale')
            ->take(4)
            ->with('media')
            ->get();

        $newArrivals = Product::active()->online()->categoryActive()->latest()->take(4)->with('media')->get();

        $todaysDeals = Product::active()->online()->categoryActive()->where('todays_deal', true)->take(8)->with('media')->get();
        $todaysDealBanner = app(SettingService::class)->getTodaysDealBanner();

        $curatedCategories = Category::where('is_curated', true)
            ->where('is_active', true)
            ->take(4)
            ->with('media')
            ->get();

        $curatedSections = $curatedCategories->map(function (Category $category) {
            $products = Product::active()->online()->categoryActive()
                ->where('category_id', $category->id)
                ->latest()
                ->take(4)
                ->with('media')
                ->get();

            return [
                'category' => $category,
                'products' => $products,
            ];
        })->filter(fn ($s) => $s['products']->isNotEmpty())->values();

        $heroSlides = HomeController::buildHeroSlides();

        $stats = [
            'products' => Product::active()->online()->categoryActive()->count(),
            'categories' => Category::where('is_active', true)->count(),
            'orders' => DB::table('orders')->count(),
            'customers' => DB::table('users')->count(),
        ];

        return compact(
            'featuredCategories',
            'bestSellers',
            'newArrivals',
            'todaysDeals',
            'todaysDealBanner',
            'curatedSections',
            'heroSlides',
            'stats'
        );
    }
}
