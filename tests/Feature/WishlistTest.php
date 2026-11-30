<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(array $overrides = []): Product
    {
        $category = Category::create([
            'name' => 'Wishlist Cat '.uniqid(),
            'slug' => 'wishlist-cat-'.uniqid(),
            'is_active' => true,
        ]);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Wish Item '.uniqid(),
            'slug' => 'wish-item-'.uniqid(),
            'price' => 100,
            'sale_price' => 100,
            'buying_price' => 60,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 10,
        ], $overrides));
    }

    public function test_guest_is_redirected_to_login_when_toggling(): void
    {
        $product = $this->makeProduct();

        $this->post(route('account.wishlist.toggle'), ['product_id' => $product->id])
            ->assertRedirect(route('login'));
    }

    public function test_user_can_add_and_remove_a_product_via_toggle(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct();

        $this->actingAs($user)
            ->postJson(route('account.wishlist.toggle'), ['product_id' => $product->id])
            ->assertOk()
            ->assertJson(['wishlisted' => true, 'message' => 'Added to wishlist.']);

        $this->assertDatabaseHas('wishlists', ['user_id' => $user->id, 'product_id' => $product->id]);

        $this->actingAs($user)
            ->postJson(route('account.wishlist.toggle'), ['product_id' => $product->id])
            ->assertOk()
            ->assertJson(['wishlisted' => false, 'message' => 'Removed from wishlist.']);

        $this->assertDatabaseMissing('wishlists', ['user_id' => $user->id, 'product_id' => $product->id]);
    }

    public function test_wishlist_page_lists_saved_products(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(['name' => 'Special Honey']);
        $user->wishlist()->attach($product);

        $this->actingAs($user)
            ->get(route('account.wishlist'))
            ->assertOk()
            ->assertSee('My Wishlist')
            ->assertSee('Special Honey')
            ->assertSee('data-wishlisted="true"', false);
    }

    public function test_wishlist_page_shows_empty_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.wishlist'))
            ->assertOk()
            ->assertSee('Your wishlist is empty');
    }

    public function test_product_id_must_exist(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('account.wishlist.toggle'), ['product_id' => 999999])
            ->assertJsonValidationErrors('product_id');
    }
}
