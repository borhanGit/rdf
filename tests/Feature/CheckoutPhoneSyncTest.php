<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\District;
use App\Models\Division;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Database\Seeders\BangladeshLocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutPhoneSyncTest extends TestCase
{
    use RefreshDatabase;

    private function seedLocations(): void
    {
        $this->seed(BangladeshLocationSeeder::class);
    }

    private function product(): Product
    {
        $category = Category::create(['name' => 'Phone Cat', 'slug' => 'phone-cat-'.uniqid(), 'is_active' => true]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Phone Sync Item',
            'slug' => 'phone-sync-item-'.uniqid(),
            'price' => 500,
            'sale_price' => 500,
            'buying_price' => 300,
            'variant_product' => false,
            'unit_type' => 'count',
            'unit' => 'pcs',
            'track_stock' => true,
            'stock_qty' => 100,
            'is_active' => true,
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Test Customer',
            'customer_email' => 'cust@example.com',
            'customer_phone' => '01711111111',
            'division_id' => Division::where('name', 'Dhaka')->value('id'),
            'district_id' => District::where('name', 'Dhaka')
                ->whereHas('division', fn ($q) => $q->where('name', 'Dhaka'))
                ->value('id'),
            'shipping_address' => 'House 12, Road 5',
            'payment_method' => 'cod',
        ], $overrides);
    }

    public function test_logged_in_user_phone_is_saved_on_checkout(): void
    {
        $this->seedLocations();
        $user = User::factory()->create(['phone' => null]);
        app(CartService::class)->add($this->product()->id, 1);

        $this->actingAs($user)
            ->post(route('checkout.place-order'), $this->payload())
            ->assertRedirect();

        $this->assertSame('01711111111', $user->fresh()->phone);
        $this->assertSame('House 12, Road 5', $user->fresh()->address);
    }

    public function test_checkout_rejects_phone_used_by_another_account(): void
    {
        $this->seedLocations();
        User::factory()->create(['phone' => '01711111111']);
        $user = User::factory()->create(['phone' => null]);
        app(CartService::class)->add($this->product()->id, 1);

        $this->actingAs($user)
            ->from(route('checkout.index'))
            ->post(route('checkout.place-order'), $this->payload())
            ->assertSessionHasErrors('customer_phone');

        $this->assertNull($user->fresh()->phone);
        $this->assertSame(0, Order::count());
    }

    public function test_guest_checkout_allows_any_phone(): void
    {
        $this->seedLocations();
        User::factory()->create(['phone' => '01711111111']);
        app(CartService::class)->add($this->product()->id, 1);

        // No actingAs — guest checkout must not be blocked by the unique phone.
        $this->post(route('checkout.place-order'), $this->payload())
            ->assertRedirect();

        $order = Order::latest('id')->first();
        $this->assertNotNull($order);
        $this->assertNull($order->user_id);
        $this->assertSame('01711111111', $order->customer_phone);
    }
}
