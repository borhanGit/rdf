<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Validation-hardening regression tests: every tightened rule must reject
 * bad input while leaving the happy path untouched.
 */
class ValidationHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'val-admin@test.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);
    }

    private function product(): Product
    {
        $category = Category::create([
            'name' => 'Val Cat',
            'slug' => 'val-cat-'.uniqid(),
            'is_active' => true,
        ]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Val Item',
            'slug' => 'val-item-'.uniqid(),
            'price' => 150,
            'sale_price' => 150,
            'buying_price' => 100,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 10,
            'is_active' => true,
        ]);
    }

    // ── Registration password policy ──────────────────────────────

    public function test_registration_rejects_short_password(): void
    {
        $response = $this->post(route('register.attempt'), [
            'name' => 'New User',
            'email' => 'short-pw@test.com',
            'password' => 'Pass1!!', // 7 chars — below the min:8 policy
            'password_confirmation' => 'Pass1!!',
        ]);

        $response->assertSessionHasErrors(['password']);
        $this->assertGuest();
    }

    public function test_registration_accepts_eight_char_password(): void
    {
        $response = $this->post(route('register.attempt'), [
            'name' => 'New User',
            'email' => 'ok-pw@test.com',
            'password' => 'Password1',
            'password_confirmation' => 'Password1',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    // ── Login throttle ────────────────────────────────────────────

    public function test_login_is_throttled_after_five_attempts(): void
    {
        RateLimiter::clear('login');

        foreach (range(1, 5) as $i) {
            $this->post(route('login.attempt'), [
                'email' => 'nobody@test.com',
                'password' => 'wrong-password',
            ]);
        }

        // 6th attempt within a minute must be throttled (429), not processed.
        $response = $this->post(route('login.attempt'), [
            'email' => 'nobody@test.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(429);
    }

    // ── Product bulk delete validation ────────────────────────────

    public function test_product_bulk_delete_rejects_invalid_ids(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->postJson(route('admin.products.bulk-delete'), [
                'ids' => ['not-an-id', 999999],
            ]);

        $response->assertStatus(422);
    }

    public function test_product_bulk_delete_still_works_with_valid_ids(): void
    {
        $admin = $this->admin();
        $product = $this->product();

        $response = $this->actingAs($admin)
            ->postJson(route('admin.products.bulk-delete'), [
                'ids' => [$product->id],
            ]);

        $response->assertOk();
        $this->assertNull($product->fresh());
    }

    // ── Cart quantity caps ────────────────────────────────────────

    public function test_cart_add_rejects_absurd_quantity(): void
    {
        $product = $this->product();

        $response = $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1000000, // above the max cap
        ]);

        $response->assertStatus(422);
    }

    public function test_cart_add_accepts_normal_quantity(): void
    {
        $product = $this->product();

        $response = $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response->assertOk();
    }

    // ── Shop price filters ────────────────────────────────────────

    public function test_shop_rejects_non_numeric_price_filter(): void
    {
        $response = $this->get(route('shop.index', ['min_price' => 'abc; DROP TABLE products']));

        $response->assertSessionHasErrors(['min_price']);
    }

    public function test_shop_accepts_numeric_price_filter(): void
    {
        $response = $this->get(route('shop.index', ['min_price' => '50']));

        $response->assertOk();
    }
}
