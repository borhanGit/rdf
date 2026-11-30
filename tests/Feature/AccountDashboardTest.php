<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountDashboardTest extends TestCase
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
            'payment_status' => Order::PAYMENT_CASH,
            'subtotal' => 300,
            'total' => 300,
            'paid_amount' => 300,
            'due_amount' => 0,
        ], $overrides));
    }

    public function test_dashboard_shows_overview_stats_and_recent_orders(): void
    {
        $user = User::factory()->create();

        $this->makeOrder($user, ['status' => Order::STATUS_DELIVERED, 'total' => 500]);
        $this->makeOrder($user, ['status' => Order::STATUS_CONFIRMED, 'total' => 250]);
        $this->makeOrder($user, ['status' => Order::STATUS_CANCELLED, 'total' => 999]);

        $this->actingAs($user)
            ->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Total Orders')
            ->assertSee('Recent Orders');
    }

    public function test_orders_page_lists_orders_with_pagination(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 12; $i++) {
            $this->makeOrder($user);
        }

        $response = $this->actingAs($user)
            ->get(route('account.orders'))
            ->assertOk()
            ->assertSee('My Orders');

        $this->assertEquals(10, $response->viewData('orders')->count());
    }

    public function test_orders_page_requires_authentication(): void
    {
        $this->get(route('account.orders'))->assertRedirect(route('login'));
    }

    public function test_user_cannot_view_another_users_order(): void
    {
        $user = User::factory()->create();
        $other = $this->makeOrder(User::factory()->create());

        $this->actingAs($user)->get(route('account.orders.show', $other))->assertForbidden();
    }
}
