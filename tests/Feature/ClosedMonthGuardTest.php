<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\MonthlyClosingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClosedMonthGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_change_is_blocked_when_order_is_in_closed_period(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => 'Walk-in Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_CASH,
            'subtotal' => 100,
            'total' => 100,
            'paid_amount' => 100,
            'due_amount' => 0,
        ]);

        Order::whereKey($order->id)->update(['created_at' => Carbon::parse('2024-03-10'), 'paid_at' => Carbon::parse('2024-03-10')]);
        $order = $order->fresh();

        $service = app(MonthlyClosingService::class);
        $service->closeMonth(Carbon::parse('2024-03-01'), Carbon::parse('2024-03-31'), 0);

        $response = $this->actingAs($admin)
            ->post(route('admin.orders.update-status', $order->id), [
                'status' => Order::STATUS_CANCELLED,
            ]);

        $response->assertSessionHasErrors(['message' => 'This month is closed. Reopen it to make changes.']);
        $this->assertSame(Order::STATUS_DELIVERED, $order->fresh()->status);
    }

    public function test_status_change_succeeds_before_months_close(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => 'Walk-in Customer',
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_CASH,
            'subtotal' => 100,
            'total' => 100,
            'paid_amount' => 0,
            'due_amount' => 0,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.orders.update-status', $order->id), [
                'status' => Order::STATUS_CANCELLED,
            ]);

        $response->assertSessionHas('success');
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
    }
}
