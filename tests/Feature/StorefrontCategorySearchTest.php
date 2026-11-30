<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCategorySearchTest extends TestCase
{
    use RefreshDatabase;

    private function makeCategory(string $name, string $slug): Category
    {
        return Category::create(['name' => $name, 'slug' => $slug, 'is_active' => true]);
    }

    private function makeProduct(Category $category, string $name): Product
    {
        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => str()->slug($name).'-'.uniqid(),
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
    }

    public function test_searching_exact_category_name_highlights_that_category_on_shop(): void
    {
        $category = $this->makeCategory('Electronics', 'electronics');
        $this->makeProduct($category, 'Wireless Charger');

        $this->get(route('shop.index', ['q' => 'Electronics']))
            ->assertOk()
            ->assertSee('Wireless Charger')
            ->assertViewHas('activeCategoryIds', fn (array $ids) => in_array($category->id, $ids));
    }

    public function test_search_without_category_match_leaves_no_category_highlighted(): void
    {
        $this->makeCategory('Electronics', 'electronics');

        $this->get(route('shop.index', ['q' => 'Wireless']))
            ->assertOk()
            ->assertViewHas('activeCategoryIds', fn (array $ids) => $ids === []);
    }

    public function test_category_links_drop_the_search_query_but_keep_filters(): void
    {
        $this->makeCategory('Mobile Phones', 'mobile-phones');
        $this->makeCategory('Grocery', 'grocery');

        $response = $this->get(route('shop.index', ['q' => 'Electron', 'sort' => 'price_asc']))->assertOk();

        $this->assertStringContainsString(route('category.show', 'mobile-phones'), $response->getContent());
        $this->assertStringNotContainsString('mobile-phones?q=', $response->getContent());
        $this->assertStringNotContainsString('grocery?q=', $response->getContent());
        $this->assertStringContainsString(route('category.show', ['slug' => 'grocery', 'sort' => 'price_asc']), $response->getContent());
    }

    public function test_category_page_filters_by_search_term(): void
    {
        $category = $this->makeCategory('Electronics', 'electronics');
        $this->makeProduct($category, 'Bluetooth Speaker');
        $this->makeProduct($category, 'USB Cable');

        $this->get(route('category.show', ['slug' => 'electronics', 'q' => 'Bluetooth']))
            ->assertOk()
            ->assertSee('Bluetooth Speaker')
            ->assertDontSee('USB Cable')
            ->assertViewHas('activeCategoryIds', fn (array $ids) => $ids === [$category->id]);
    }
}
