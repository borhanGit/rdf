<?php

namespace Tests\Feature;

use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\User;
use App\Services\MonthlyClosingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Regression tests for the §10 audit fix: ReportController::payDue must
 * delegate to OrderService::collectDuePayment() so every due collection
 * writes an order_payments row AND a customer_payment ledger row, and
 * respects closed months.
 */
class PayDueDelegationTest extends TestCase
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

    private function dueOrder(User $customer): Order
    {
        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_DUE,
            'subtotal' => 100,
            'total' => 100,
            'paid_amount' => 0,
            'due_amount' => 100,
        ]);

        // Backdate so this order never collides with a current-month closing.
        Order::whereKey($order->id)->update(['created_at' => Carbon::parse('2024-03-10')]);

        return $order->fresh();
    }

    public function test_pay_due_writes_order_payment_and_customer_payment_ledger_row(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $order = $this->dueOrder($customer);

        $response = $this->actingAs($admin)
            ->post(route('admin.reports.due-orders.pay', [$customer->id, $order->id]), [
                'amount' => 40,
            ]);

        $response->assertSessionHas('success');

        // Order updated through the service path.
        $order = $order->fresh();
        $this->assertSame(40.0, (float) $order->paid_amount);
        $this->assertSame(60.0, (float) $order->due_amount);
        $this->assertSame(Order::PAYMENT_PARTIAL, $order->payment_status);

        // An order_payments row must exist (the old duplicate path skipped it).
        $payment = OrderPayment::where('order_id', $order->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame(40.0, (float) $payment->amount);

        // A customer_payment ledger row must exist (cash is now tracked).
        $txn = MoneyTransaction::where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)
            ->where('reference_id', $order->id)
            ->first();
        $this->assertNotNull($txn);
        $this->assertSame(40.0, (float) $txn->amount);
        $this->assertSame(MoneyTransaction::DIRECTION_IN, $txn->direction);
    }

    public function test_full_settlement_marks_order_paid(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $order = $this->dueOrder($customer);

        $this->actingAs($admin)
            ->post(route('admin.reports.due-orders.pay', [$customer->id, $order->id]), [
                'amount' => 100,
            ]);

        $order = $order->fresh();
        $this->assertSame(0.0, (float) $order->due_amount);
        // POS convention: a fully settled counter sale is payment_status = cash.
        $this->assertSame(Order::PAYMENT_CASH, $order->payment_status);
    }

    public function test_pay_due_is_blocked_when_current_month_is_closed(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $order = $this->dueOrder($customer);

        // Close the CURRENT month — the cash moves today, so today's period governs.
        $service = app(MonthlyClosingService::class);
        $service->closeMonth(now()->startOfMonth(), now()->endOfMonth(), 0);

        $response = $this->actingAs($admin)
            ->post(route('admin.reports.due-orders.pay', [$customer->id, $order->id]), [
                'amount' => 40,
            ]);

        $response->assertSessionHasErrors(['message' => 'This month is closed. Reopen it to make changes.']);

        // Nothing changed: no payment, no ledger row, order untouched.
        $this->assertSame(0, OrderPayment::where('order_id', $order->id)->count());
        $this->assertSame(
            0,
            MoneyTransaction::where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)->count()
        );
        $this->assertSame(100.0, (float) $order->fresh()->due_amount);
    }

    public function test_overpayment_is_rejected_by_validation(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $order = $this->dueOrder($customer);

        $response = $this->actingAs($admin)
            ->post(route('admin.reports.due-orders.pay', [$customer->id, $order->id]), [
                'amount' => 150,
            ]);

        $response->assertSessionHasErrors(['amount']);
        $this->assertSame(100.0, (float) $order->fresh()->due_amount);
    }
}
