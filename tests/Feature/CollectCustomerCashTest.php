<?php

namespace Tests\Feature;

use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Staff;
use App\Models\User;
use App\Services\MonthlyClosingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Collect Cash on the due-orders report page: one amount spread across the
 * customer's due orders oldest-first (the cash twin of Pay Supplier), with
 * backdating guarded by closed months (§10.9) and POS-only cashbox rows (§10.5).
 */
class CollectCustomerCashTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin-'.uniqid().'@test.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);
    }

    private function customer(): User
    {
        return User::create([
            'name' => 'Due Customer',
            'email' => 'due-'.uniqid().'@test.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);
    }

    private function dueOrder(User $customer, float $due, string $createdAt): Order
    {
        $order = Order::create([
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

        // Backdate so ordering (and closing collisions) are deterministic.
        Order::whereKey($order->id)->update(['created_at' => Carbon::parse($createdAt)]);

        return $order->fresh();
    }

    public function test_collect_cash_spreads_oldest_first_across_due_orders(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $old = $this->dueOrder($customer, 60, '2024-03-10');
        $new = $this->dueOrder($customer, 40, '2024-03-20');

        $response = $this->actingAs($admin)
            ->post(route('admin.reports.due-orders.collect', $customer->id), [
                'amount' => 70,
            ]);

        $response->assertSessionHas('success');

        // Oldest order fully settled first (60 of the 70)...
        $old = $old->fresh();
        $this->assertSame(0.0, (float) $old->due_amount);
        $this->assertSame(Order::PAYMENT_CASH, $old->payment_status);
        $this->assertNotNull($old->paid_at);

        // ...remainder lands on the newer order as a partial payment.
        $new = $new->fresh();
        $this->assertSame(10.0, (float) $new->paid_amount);
        $this->assertSame(30.0, (float) $new->due_amount);
        $this->assertSame(Order::PAYMENT_PARTIAL, $new->payment_status);
        $this->assertNull($new->paid_at);

        // One order_payments row per touched order.
        $this->assertSame(1, OrderPayment::where('order_id', $old->id)->count());
        $this->assertSame(1, OrderPayment::where('order_id', $new->id)->count());

        // POS orders land in the cashbox: 60 + 10 = 70 recorded.
        $txnTotal = MoneyTransaction::where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)
            ->whereIn('reference_id', [$old->id, $new->id])
            ->sum('amount');
        $this->assertSame(70.0, (float) $txnTotal);
    }

    public function test_backdated_full_settlement_books_on_the_given_date(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $order = $this->dueOrder($customer, 100, '2024-05-01');

        $this->actingAs($admin)
            ->post(route('admin.reports.due-orders.collect', $customer->id), [
                'amount' => 100,
                'date' => '2024-05-15',
                'note' => 'settled in cash',
            ])
            ->assertSessionHas('success');

        $order = $order->fresh();
        $this->assertSame(Order::PAYMENT_CASH, $order->payment_status);

        // Profit attribution (realized rule) books on the collection date.
        $this->assertTrue(Carbon::parse('2024-05-15')->isSameDay($order->paid_at));

        $payment = OrderPayment::where('order_id', $order->id)->first();
        $this->assertTrue(Carbon::parse('2024-05-15')->isSameDay($payment->paid_at));
        $this->assertSame('settled in cash', $payment->note);
    }

    public function test_backdated_collection_is_blocked_when_target_month_is_closed(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $order = $this->dueOrder($customer, 100, '2024-05-01');

        // Close May 2024, then try to collect into it (§10.9).
        app(MonthlyClosingService::class)
            ->closeMonth(Carbon::parse('2024-05-01'), Carbon::parse('2024-05-31'), 0);

        $response = $this->actingAs($admin)
            ->post(route('admin.reports.due-orders.collect', $customer->id), [
                'amount' => 100,
                'date' => '2024-05-15',
            ]);

        $response->assertSessionHasErrors(['message' => 'This month is closed. Reopen it to make changes.']);

        // Nothing moved.
        $this->assertSame(0, OrderPayment::where('order_id', $order->id)->count());
        $this->assertSame(
            0,
            MoneyTransaction::where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)->count()
        );
        $this->assertSame(100.0, (float) $order->fresh()->due_amount);
    }

    public function test_amount_above_customer_balance_is_rejected_by_validation(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $order = $this->dueOrder($customer, 100, '2024-03-10');

        $response = $this->actingAs($admin)
            ->post(route('admin.reports.due-orders.collect', $customer->id), [
                'amount' => 150,
            ]);

        $response->assertSessionHasErrors(['amount']);
        $this->assertSame(100.0, (float) $order->fresh()->due_amount);
        $this->assertSame(0, OrderPayment::count());
    }

    public function test_collect_cash_requires_view_reports_permission_for_staff(): void
    {
        // Staff WITH a role (passes IsAdmin) but WITHOUT view_reports is
        // stopped by the controller's permission middleware.
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        $role = Role::create(['name' => 'CollectOnly', 'guard_name' => 'web']);
        $role->syncPermissions(['view_pos']);

        $staff = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $staff->id, 'role_id' => $role->id]);
        $staff->assignRole($role);

        // withoutExceptionHandling: rendering the 403 error page hits the
        // pre-existing tempnam() env bug (same as StaffPermissionTest); assert
        // the thrown HttpException instead.
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($staff)
                ->post(route('admin.reports.due-orders.collect', $staff->id), ['amount' => 10]);
            $this->fail('Expected the staff member to be forbidden.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }
}
