<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductOnlineVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(array $overrides = []): Product
    {
        $category = Category::create(['name' => 'Online Cat', 'slug' => 'online-cat-'.uniqid(), 'is_active' => true]);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Online Item',
            'slug' => 'online-item-'.uniqid(),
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
        ], $overrides));
    }

    public function test_admin_can_toggle_online_flag(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = $this->makeProduct(['online' => true]);

        $this->actingAs($admin)
            ->post(route('admin.products.toggle-online', $product))
            ->assertOk()
            ->assertJson(['success' => true, 'status' => false]);
        $this->assertFalse($product->fresh()->online);

        $this->actingAs($admin)
            ->post(route('admin.products.toggle-online', $product))
            ->assertOk()
            ->assertJson(['success' => true, 'status' => true]);
        $this->assertTrue($product->fresh()->online);
    }

    public function test_offline_product_is_hidden_from_storefront_listings(): void
    {
        $offline = $this->makeProduct(['name' => 'Offline Item', 'slug' => 'offline-item', 'online' => false]);
        $online = $this->makeProduct(['name' => 'Visible Item', 'slug' => 'visible-item', 'online' => true]);

        $home = $this->get(route('home'))->assertOk();
        $this->assertStringNotContainsString('Offline Item', $home->getContent());
        $this->assertStringContainsString('Visible Item', $home->getContent());

        $shop = $this->get(route('shop.index'))->assertOk();
        $this->assertStringNotContainsString('Offline Item', $shop->getContent());
        $this->assertStringContainsString('Visible Item', $shop->getContent());

        $categoryPage = $this->get(route('category.show', $offline->category->slug))->assertOk();
        $this->assertStringNotContainsString('Offline Item', $categoryPage->getContent());
    }

    public function test_offline_product_detail_page_returns_404(): void
    {
        $offline = $this->makeProduct(['slug' => 'hidden-item', 'online' => false]);

        $this->get(route('product.show', $offline->slug))->assertNotFound();
    }

    public function test_online_product_detail_page_renders(): void
    {
        $online = $this->makeProduct(['name' => 'Shown Item', 'slug' => 'shown-item', 'online' => true]);

        $this->get(route('product.show', $online->slug))
            ->assertOk()
            ->assertSee('Shown Item');
    }
}
