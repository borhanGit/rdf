<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class HomepageProductCacheBustTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_product_busts_homepage_cache_so_sections_show_it(): void
    {
        $category = Category::create([
            'name' => 'Akeem Griffin',
            'slug' => 'akeem-griffin-cache-bust',
            'is_active' => true,
            'is_featured' => true,
            'is_curated' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Curated for you');
        $this->assertTrue(Cache::has('homepage_v2'), 'Homepage payload should be cached while the catalog is empty');

        Product::create([
            'category_id' => $category->id,
            'name' => 'Davis Bishop',
            'slug' => 'davis-bishop-cache-bust',
            'price' => 100,
            'sale_price' => 100,
            'buying_price' => 50,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 50,
            'is_active' => true,
            'online' => true,
        ]);

        $this->assertFalse(
            Cache::has('homepage_v2'),
            'Creating a product must bust the homepage cache (wasChanged() is false on create)'
        );

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Davis Bishop')
            ->assertSee('Curated for you');
    }
}
