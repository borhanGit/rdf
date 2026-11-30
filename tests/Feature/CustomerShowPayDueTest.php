<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Customer View page: due/partial orders get the emerald Pay Due button and
 * the shared Record Cash Payment modal (extracted from the due-orders page);
 * paid rows and users without edit_orders never see the button.
 */
class CustomerShowPayDueTest extends TestCase
{
    use RefreshDatabase;

    private function seedPermissions(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function customer(): User
    {
        return User::create([
            'name' => 'Show Due Customer',
            'email' => 'show-due-'.uniqid().'@test.com',
            'phone' => '01755556666',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);
    }

    private function orderFor(User $customer, string $payment, float $due): Order
    {
        return Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => $payment,
            'subtotal' => 1000,
            'total' => 1000,
            'paid_amount' => 1000 - $due,
            'due_amount' => $due,
        ]);
    }

    public function test_show_page_renders_pay_due_and_modal_for_due_order(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $order = $this->orderFor($customer, Order::PAYMENT_DUE, 500);

        $response = $this->actingAs($admin)->get(route('admin.customers.show', $customer));

        $response->assertOk();
        $response->assertSee('Pay Due');
        $response->assertSee('Record Cash Payment');
        $response->assertSee('openPaymentModal(', false);
        $response->assertSee($order->order_number);
        // Modal posts to the existing single-order payment route.
        $response->assertSee('/admin/reports/due-orders/'.$customer->id.'/orders', false);
        // Due column shows the outstanding amount.
        $response->assertSee(format_price(500));
    }

    public function test_show_page_hides_pay_due_for_paid_orders(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $this->orderFor($customer, Order::PAYMENT_PAID, 0);

        $response = $this->actingAs($admin)->get(route('admin.customers.show', $customer));

        $response->assertOk();
        $response->assertDontSee('Pay Due');
        $response->assertSee('—');
    }

    public function test_show_page_lists_previous_due_row_when_present(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $customer->update(['previous_due' => 750]);

        $response = $this->actingAs($admin)->get(route('admin.customers.show', $customer));

        $response->assertOk();
        $response->assertSee('Previous Due');
        $response->assertSee('Carried over balance');
        $response->assertSee(format_price(750));
    }

    public function test_show_page_hides_previous_due_row_when_zero(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();

        $response = $this->actingAs($admin)->get(route('admin.customers.show', $customer));

        $response->assertOk();
        $response->assertDontSee('Carried over balance');
    }

    public function test_show_page_hides_pay_due_without_edit_orders_permission(): void
    {
        $this->seedPermissions();

        $customer = $this->customer();
        $this->orderFor($customer, Order::PAYMENT_DUE, 500);

        $role = Role::create(['name' => 'Show Only Viewer', 'guard_name' => 'web']);
        $role->syncPermissions(['view_customers']);
        $staff = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $staff->id, 'role_id' => $role->id]);
        $staff->assignRole($role);

        $response = $this->actingAs($staff)->get(route('admin.customers.show', $customer));

        $response->assertOk();
        $response->assertSee('Show Due Customer');
        $response->assertDontSee('Pay Due');
    }
}
