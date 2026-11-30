<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Purchase & Sale Report: sales vs purchase totals and dues for the
 * selected date range, with PDF download (cancelled orders excluded).
 */
class PurchaseSaleReportTest extends TestCase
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

    /**
     * Two live orders (one due), one cancelled order, one purchase this
     * month and one from last month — dates are relative so the explicit
     * "This month" preset always captures the current-month fixtures.
     */
    private function fixtures(): void
    {
        $businessId = Business::forCurrent()->id;

        $this->makeOrder(1000, 400, Order::STATUS_PENDING, now()->startOfMonth()->addMinutes(10));
        $this->makeOrder(700, 0, Order::STATUS_DELIVERED, now()->startOfMonth()->addMinutes(20), Order::PAYMENT_PAID);
        $this->makeOrder(999, 50, Order::STATUS_CANCELLED, now()->startOfMonth()->addMinutes(30));

        $supplier = Supplier::create(['business_id' => $businessId, 'name' => 'PS Suppliers', 'phone' => '1']);

        Purchase::create([
            'business_id' => $businessId,
            'supplier_id' => $supplier->id,
            'purchase_number' => 'PO-PS-1',
            'total_amount' => 600,
            'paid_amount' => 500,
            'due_amount' => 100,
            'payment_status' => Purchase::PAYMENT_PARTIAL,
            'purchase_date' => now()->toDateString(),
        ]);

        Purchase::create([
            'business_id' => $businessId,
            'supplier_id' => $supplier->id,
            'purchase_number' => 'PO-PS-2',
            'total_amount' => 50,
            'paid_amount' => 40,
            'due_amount' => 10,
            'payment_status' => Purchase::PAYMENT_PARTIAL,
            'purchase_date' => now()->subMonth()->toDateString(),
        ]);
    }

    private function makeOrder(float $total, float $due, string $status, $createdAt, string $payment = Order::PAYMENT_DUE): Order
    {
        $customer = User::factory()->create();

        $order = Order::create([
            'order_number' => 'PS-'.uniqid(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => 'online',
            'status' => $status,
            'payment_status' => $payment,
            'subtotal' => $total,
            'total' => $total,
            'paid_amount' => $total - $due,
            'due_amount' => $due,
        ]);

        $order->forceFill(['created_at' => $createdAt])->save();

        return $order;
    }

    public function test_purchase_sale_report_this_month_preset(): void
    {
        $this->fixtures();

        $this->actingAs($this->admin())
            ->get(route('admin.reports.purchase-sale', ['age' => 'month']))
            ->assertOk()
            ->assertSee(format_price(1700))   // total sale (live orders only)
            ->assertSee(format_price(400))    // sale due
            ->assertSee(format_price(600))    // total purchase (this month)
            ->assertSee(format_price(100))    // purchase due
            ->assertSee(format_price(1100))   // sale - purchase
            ->assertSee(format_price(300))    // net due
            ->assertDontSee(format_price(999)) // cancelled order excluded
            ->assertDontSee(format_price(450)) // its ৳50 due excluded from sale due
            ->assertDontSee(format_price(50)); // last month's purchase excluded
    }

    public function test_purchase_sale_report_custom_range_captures_last_month(): void
    {
        $this->fixtures();

        $this->actingAs($this->admin())
            ->get(route('admin.reports.purchase-sale', [
                'age' => 'custom',
                'date_from' => now()->subMonth()->startOfMonth()->toDateString(),
                'date_to' => now()->subMonth()->endOfMonth()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee(format_price(50))    // last month's purchase
            ->assertSee(format_price(10))    // its due
            ->assertSee(format_price(0))     // no sales last month
            ->assertDontSee(format_price(1700))
            ->assertDontSee(format_price(600));
    }

    public function test_purchase_sale_report_last_month_preset_filter(): void
    {
        $this->fixtures();

        $this->actingAs($this->admin())
            ->get(route('admin.reports.purchase-sale', ['age' => 'last_month']))
            ->assertOk()
            ->assertSee(format_price(50))
            ->assertDontSee(format_price(1700))
            ->assertDontSee(format_price(600));
    }

    public function test_purchase_sale_report_pdf_downloads_as_attachment(): void
    {
        $this->fixtures();

        $this->actingAs($this->admin())
            ->get(route('admin.reports.purchase-sale.pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_purchase_sale_report_requires_view_reports(): void
    {
        $this->seedPermissions();

        $role = Role::create(['name' => 'Purchase Sale Denied', 'guard_name' => 'web']);
        $staff = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $staff->id, 'role_id' => $role->id]);
        $staff->assignRole($role);

        $this->actingAs($staff)
            ->get(route('admin.reports.purchase-sale'))
            ->assertForbidden();
    }
}
