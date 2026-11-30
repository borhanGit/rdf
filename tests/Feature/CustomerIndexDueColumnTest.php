<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Customers list Due column: previous_due + due/partial order dues via one
 * aggregate (mirrors User::dueBalance()), rendered on the full page and in
 * the inline-search AJAX partial (same style as Suppliers' Payable column).
 */
class CustomerIndexDueColumnTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function customer(string $name, float $previousDue = 0): User
    {
        return User::create([
            'name' => $name,
            'email' => 'due-col-'.uniqid().'@test.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
            'previous_due' => $previousDue,
        ]);
    }

    private function dueOrder(User $customer, float $due): Order
    {
        return Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_DUE,
            'subtotal' => $due,
            'total' => $due,
            'paid_amount' => 0,
            'due_amount' => $due,
        ]);
    }

    public function test_due_column_shows_previous_due_plus_order_dues(): void
    {
        $admin = $this->admin();
        $customer = $this->customer('Due Column Customer', 4000);
        $this->dueOrder($customer, 173);

        $response = $this->actingAs($admin)->get(route('admin.customers.index'));

        $response->assertOk();
        $response->assertSee('৳4,173');

        $row = collect($response->viewData('customers')->items())->firstWhere('id', $customer->id);
        $this->assertSame(4000.0, (float) $row->previous_due);
        $this->assertSame(173.0, (float) $row->due_sum);
    }

    public function test_due_column_shows_zero_for_customer_without_dues(): void
    {
        $admin = $this->admin();
        $customer = $this->customer('Zero Due Customer');

        $response = $this->actingAs($admin)->get(route('admin.customers.index'));

        $response->assertOk();
        $response->assertSee('৳0');

        $row = collect($response->viewData('customers')->items())->firstWhere('id', $customer->id);
        $this->assertSame(0.0, (float) ($row->due_sum ?? 0));
    }

    public function test_due_column_ignores_paid_orders(): void
    {
        $admin = $this->admin();
        $customer = $this->customer('Paid Only Customer');

        Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => 999,
            'total' => 999,
            'paid_amount' => 999,
            'due_amount' => 0,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.customers.index'));

        $response->assertOk();

        $row = collect($response->viewData('customers')->items())->firstWhere('id', $customer->id);
        $this->assertSame(1, (int) $row->orders_count);
        $this->assertSame(0.0, (float) ($row->due_sum ?? 0));
    }

    public function test_ajax_search_partial_includes_due_column(): void
    {
        $admin = $this->admin();
        $this->customer('Partial Due Match', 2500);
        $this->customer('Partial Due Other', 800);

        $response = $this->actingAs($admin)
            ->get(route('admin.customers.index', ['q' => 'Partial Due Match']), ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertOk();
        $response->assertDontSee('</html>', false);
        $response->assertSee('Partial Due Match');
        $response->assertDontSee('Partial Due Other');
        $response->assertSee('৳2,500');
    }
}
