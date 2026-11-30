<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(User $user, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'order_type' => Order::TYPE_ONLINE,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => 300,
            'total' => 300,
            'paid_amount' => 300,
            'due_amount' => 0,
        ], $overrides));
    }

    public function test_admin_dashboard_shows_last_7_days_analytics_above_recent_orders(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        // Realized sales (counted): paid online + POS.
        $this->makeOrder($admin, ['total' => 500, 'payment_status' => Order::PAYMENT_PAID]);
        $this->makeOrder($admin, ['total' => 250, 'order_type' => Order::TYPE_POS, 'status' => Order::STATUS_CONFIRMED]);
        // Cancelled order must NOT be included in the 7-day total.
        $this->makeOrder($admin, ['total' => 999, 'status' => Order::STATUS_CANCELLED]);

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Last 7 Days Analytics')
            ->assertSee('Recent Orders')
            ->assertSee('750');
    }

    public function test_dashboard_inventory_counts_match_stock_management(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::create(['name' => 'Cat', 'slug' => 'cat', 'is_active' => true]);

        $base = [
            'category_id' => $category->id, 'price' => 100, 'sale_price' => 100,
            'buying_price' => 10, 'variant_product' => false, 'unit_type' => 'count',
            'unit' => 'pcs', 'track_stock' => true,
        ];

        Product::create(array_merge($base, ['name' => 'In', 'slug' => 'in', 'stock_qty' => 10, 'low_stock_threshold' => 5]));   // in stock
        Product::create(array_merge($base, ['name' => 'Low', 'slug' => 'low', 'stock_qty' => 2, 'low_stock_threshold' => 5]));   // low
        Product::create(array_merge($base, ['name' => 'Out', 'slug' => 'out', 'stock_qty' => 0, 'low_stock_threshold' => 5]));   // out
        Product::create(array_merge($base, ['name' => 'Untracked', 'slug' => 'untracked', 'track_stock' => false, 'stock_qty' => 0])); // excluded

        $stats = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->viewData('stats');

        $this->assertEquals(3, $stats['total_products']);
        $this->assertEquals(1, $stats['low_stock']);
        $this->assertEquals(1, $stats['out_of_stock']);

        $inStock = $stats['total_products'] - $stats['low_stock'] - $stats['out_of_stock'];
        $this->assertEquals(1, $inStock);
        $this->assertGreaterThanOrEqual(0, $inStock);
    }
}
