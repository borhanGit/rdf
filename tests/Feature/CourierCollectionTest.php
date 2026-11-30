<?php

namespace Tests\Feature;

use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Staff;
use App\Models\User;
use App\Services\MonthlyClosingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * "Mark as Collect" on the Collections page: ticking a row's checkbox
 * immediately posts that id → `courier_collected_at` — a VISUAL mark only.
 * No payment row, no due change, no cashbox write. The page renders a
 * disabled "already collected" checkbox + Collected pill for flagged rows;
 * the PDF keeps the ✓ in the Order # column.
 */
class CourierCollectionTest extends TestCase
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
            'name' => 'Test Customer',
            'email' => 'courier-'.uniqid().'@test.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);
    }

    private function prepaidOnlineOrder(User $customer, float $amount): Order
    {
        return Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => '01712345678',
            'order_type' => Order::TYPE_ONLINE,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => $amount,
            'total' => $amount,
            'paid_amount' => $amount,
            'due_amount' => 0,
        ]);
    }

    public function test_bulk_mark_flags_posted_ids_without_moving_money(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $a = $this->prepaidOnlineOrder($customer, 560);
        $b = $this->prepaidOnlineOrder($customer, 410);

        $response = $this->actingAs($admin)
            ->post(route('admin.reports.collections.collect'), [
                'order_ids' => [$a->id, $b->id],
            ]);

        $response->assertSessionHas('success');

        foreach ([$a, $b] as $order) {
            $this->assertNotNull($order->fresh()->courier_collected_at, 'flag is set');
        }

        // Visual mark only — no payment row, no due change, no cashbox row.
        $this->assertSame(0, OrderPayment::count());
        $this->assertSame(0, MoneyTransaction::where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)->count());
        $this->assertSame(0.0, (float) $a->fresh()->due_amount, 'due untouched');
        $this->assertSame(560.0, (float) $a->fresh()->paid_amount, 'paid amount untouched');
        $this->assertSame(Order::PAYMENT_PAID, $a->fresh()->payment_status);

        // The money table now renders the disabled "Already collected"
        // checkbox for the flagged rows.
        $page = $this->actingAs($admin)->get(route('admin.reports.collections'));
        $page->assertOk();
        $page->assertSee('title="Already collected"', false);
        $rows = $page->viewData('paginatedCollections')->getCollection();
        $this->assertTrue($rows->contains('id', $a->id), 'flagged order listed');
        $this->assertNotNull($rows->firstWhere('id', $a->id)->courier_collected_at, 'row carries the collected flag');
    }

    public function test_single_order_mark_flags_only_that_order(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $marked = $this->prepaidOnlineOrder($customer, 300);
        $other = $this->prepaidOnlineOrder($customer, 75);

        $this->actingAs($admin)
            ->post(route('admin.reports.collections.collect'), [
                'order_ids' => [$marked->id],
            ])
            ->assertSessionHas('success');

        $this->assertNotNull($marked->fresh()->courier_collected_at, 'marked order flagged');
        $this->assertNull($other->fresh()->courier_collected_at, 'other order untouched');

        $page = $this->actingAs($admin)->get(route('admin.reports.collections'));
        $page->assertOk();
        $page->assertSee('title="Already collected"', false);
        $rows = $page->viewData('paginatedCollections')->getCollection();
        $this->assertNotNull($rows->firstWhere('id', $marked->id)->courier_collected_at, 'marked row carries the collected flag');
        $this->assertNull($rows->firstWhere('id', $other->id)->courier_collected_at, 'other row still pending');
    }

    public function test_empty_selection_is_rejected_by_validation(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->post(route('admin.reports.collections.collect'), ['order_ids' => []]);

        $response->assertSessionHasErrors(['order_ids']);
        $this->assertSame(0, OrderPayment::count());
    }

    public function test_marking_accepts_any_posted_id_and_moves_no_money(): void
    {
        // The button is a plain update of the posted ids — even a POS due
        // order is flagged, while its due and payment data stay untouched.
        $admin = $this->admin();
        $customer = $this->customer();
        $pos = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_DUE,
            'subtotal' => 90,
            'total' => 90,
            'paid_amount' => 0,
            'due_amount' => 90,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.reports.collections.collect'), ['order_ids' => [$pos->id]]);

        $response->assertSessionHas('success');
        $this->assertNotNull($pos->fresh()->courier_collected_at, 'posted id flagged');
        $this->assertSame(90.0, (float) $pos->fresh()->due_amount, 'due untouched');
        $this->assertSame(Order::PAYMENT_DUE, $pos->fresh()->payment_status, 'payment status untouched');
        $this->assertSame(0, OrderPayment::count());
        $this->assertSame(0, MoneyTransaction::where('type', MoneyTransaction::TYPE_CUSTOMER_PAYMENT)->count());
    }

    public function test_closed_month_blocks_marking(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $order = $this->prepaidOnlineOrder($customer, 100);

        app(MonthlyClosingService::class)
            ->closeMonth(now()->startOfMonth(), now()->endOfMonth(), 0);

        $response = $this->actingAs($admin)
            ->post(route('admin.reports.collections.collect'), ['order_ids' => [$order->id]]);

        $response->assertSessionHas('error');
        $this->assertNull($order->fresh()->courier_collected_at, 'flag not set in a closed month');
    }

    public function test_marking_requires_view_reports_permission_for_staff(): void
    {
        // Staff WITH a role (passes IsAdmin) but WITHOUT view_reports is
        // stopped by the controller's permission middleware.
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        $role = Role::create(['name' => 'CourierNoReports', 'guard_name' => 'web']);
        $role->syncPermissions(['view_pos']);

        $staff = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $staff->id, 'role_id' => $role->id]);
        $staff->assignRole($role);

        // withoutExceptionHandling: rendering the 403 error page hits the
        // pre-existing tempnam() env bug; assert the thrown HttpException.
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($staff)
                ->post(route('admin.reports.collections.collect'), ['order_ids' => [1]]);
            $this->fail('Expected the staff member to be forbidden.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_page_renders_select_all_batch_form_when_pending_rows_exist(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $pending = $this->prepaidOnlineOrder($customer, 500);

        $page = $this->actingAs($admin)->get(route('admin.reports.collections'));
        $page->assertOk();
        $page->assertSee('title="Select all pending"', false);
        $page->assertSee('id="collect-all-form"', false);
        $page->assertSee('name="order_ids[]" value="'.$pending->id.'"', false);
    }

    public function test_select_all_batch_form_hidden_when_all_rows_collected(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $done = $this->prepaidOnlineOrder($customer, 500);
        $done->courier_collected_at = now();
        $done->save();

        $page = $this->actingAs($admin)->get(route('admin.reports.collections'));
        $page->assertOk();
        $page->assertDontSee('id="collect-all-form"', false);
    }
}
