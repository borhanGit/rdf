<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Every report date filter defaults to the "All" preset when no age param
 * is sent: due / profit-loss / collections / purchase-sale all open with
 * the full history instead of Today (or This month).
 */
class ReportDefaultAllFilterTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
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

        Order::whereKey($order->id)->update(['created_at' => Carbon::parse($createdAt)]);

        return $order->fresh();
    }

    public function test_due_report_default_includes_orders_from_any_date(): void
    {
        $admin = $this->admin();
        $old = User::factory()->create(['is_admin' => false, 'name' => 'Default All Old Customer']);
        $recent = User::factory()->create(['is_admin' => false, 'name' => 'Default All Recent Customer']);
        $this->dueOrder($old, 75, '2024-02-10');
        $this->dueOrder($recent, 25, now()->toDateString().' 09:00:00');

        $response = $this->actingAs($admin)->get(route('admin.reports.due'));

        $response->assertOk();
        $summary = $response->viewData('summary');
        $this->assertSame(2, $summary['customers']);
        $this->assertEquals(100, $summary['total_due']);
        $response->assertSee('Default All Old Customer');
        $response->assertSee('Default All Recent Customer');
        $this->assertSame('all', $response->viewData('filter'));
    }

    public function test_due_report_today_preset_still_excludes_older_orders(): void
    {
        $admin = $this->admin();
        $old = User::factory()->create(['is_admin' => false, 'name' => 'Default All Old Customer']);
        $recent = User::factory()->create(['is_admin' => false, 'name' => 'Default All Recent Customer']);
        $this->dueOrder($old, 75, '2024-02-10');
        $this->dueOrder($recent, 25, now()->toDateString().' 09:00:00');

        $response = $this->actingAs($admin)->get(route('admin.reports.due', ['age' => 'today']));

        $response->assertOk();
        $summary = $response->viewData('summary');
        $this->assertSame(1, $summary['customers']);
        $this->assertEquals(25, $summary['total_due']);
        $response->assertSee('Default All Recent Customer');
        $response->assertDontSee('Default All Old Customer');
    }

    public function test_profit_loss_default_includes_past_expenses(): void
    {
        $businessId = Business::forCurrent()->id;

        Expense::create([
            'business_id' => $businessId,
            'category' => 'Default All Rent',
            'amount' => 1357,
            'expense_date' => now()->subMonth()->toDateString(),
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.reports.profit-loss'));

        $response->assertOk();
        $this->assertSame('all', $response->viewData('filter'));
        $response->assertSee(format_price(1357));
    }

    public function test_collections_default_includes_earlier_orders(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['is_admin' => false]);

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => '01712345678',
            'order_type' => Order::TYPE_ONLINE,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => 500,
            'total' => 500,
            'paid_amount' => 500,
            'due_amount' => 0,
        ]);
        $order->forceFill(['created_at' => now()->subDay()])->save();

        $page = $this->actingAs($admin)->get(route('admin.reports.collections'));

        $page->assertOk();
        $rows = $page->viewData('paginatedCollections')->getCollection();
        $this->assertTrue($rows->contains('id', $order->id), 'yesterday prepaid order listed under All');
    }

    public function test_purchase_sale_default_includes_earlier_purchases(): void
    {
        $businessId = Business::forCurrent()->id;

        $supplier = Supplier::create(['business_id' => $businessId, 'name' => 'Default All Supplier', 'phone' => '1']);

        Purchase::create([
            'business_id' => $businessId,
            'supplier_id' => $supplier->id,
            'purchase_number' => 'PO-DEFAULT-ALL',
            'total_amount' => 50,
            'paid_amount' => 40,
            'due_amount' => 10,
            'payment_status' => Purchase::PAYMENT_PARTIAL,
            'purchase_date' => now()->subMonth()->toDateString(),
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.reports.purchase-sale'));

        $response->assertOk();
        $this->assertSame('all', $response->viewData('filter'));
        $response->assertSee(format_price(50));
        $response->assertSee(format_price(10));
    }
}
