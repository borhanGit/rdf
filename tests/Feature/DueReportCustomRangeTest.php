<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Due Customers report date filter: age=custom honours date_from/date_to
 * (same Custom range UX as the other report pages), presets unchanged.
 */
class DueReportCustomRangeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Host phpunit cannot write to storage/app/mpdf/tmp (env bug), so the
        // PDF render needs a writable temp dir — same override as manual runs.
        $dir = sys_get_temp_dir().'/mpdf-test-'.uniqid();
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        config()->set('pdf.tempDir', $dir);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin-'.uniqid().'@test.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);
    }

    private function customer(string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => 'due-range-'.uniqid().'@test.com',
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

        Order::whereKey($order->id)->update(['created_at' => Carbon::parse($createdAt)]);

        return $order->fresh();
    }

    public function test_custom_range_returns_only_orders_within_bounds(): void
    {
        $admin = $this->admin();
        $inside = $this->customer('Range Inside Customer');
        $outside = $this->customer('Range Outside Customer');
        $this->dueOrder($inside, 100, '2024-03-10');
        $this->dueOrder($outside, 200, '2024-05-10');

        $response = $this->actingAs($admin)->get(route('admin.reports.due', [
            'age' => 'custom',
            'date_from' => '2024-03-01',
            'date_to' => '2024-03-31',
        ]));

        $response->assertOk();
        $summary = $response->viewData('summary');
        $this->assertSame(1, $summary['customers']);
        $this->assertEquals(100, $summary['total_due']);
        $response->assertSee('Range Inside Customer');
        $response->assertDontSee('Range Outside Customer');
    }

    public function test_custom_range_boundaries_are_inclusive(): void
    {
        $admin = $this->admin();
        $startEdge = $this->customer('Range Start Edge Customer');
        $endEdge = $this->customer('Range End Edge Customer');
        $this->dueOrder($startEdge, 10, '2024-03-01 00:00:00');
        $this->dueOrder($endEdge, 20, '2024-03-31 23:59:59');

        $response = $this->actingAs($admin)->get(route('admin.reports.due', [
            'age' => 'custom',
            'date_from' => '2024-03-01',
            'date_to' => '2024-03-31',
        ]));

        $response->assertOk();
        $summary = $response->viewData('summary');
        $this->assertSame(2, $summary['customers']);
        $this->assertEquals(30, $summary['total_due']);
    }

    public function test_today_filter_shows_only_todays_due_orders(): void
    {
        $admin = $this->admin();
        $todayCustomer = $this->customer('Range Today Customer');
        $oldCustomer = $this->customer('Range Old Customer');
        $this->dueOrder($todayCustomer, 50, now()->toDateString().' 10:00:00');
        $this->dueOrder($oldCustomer, 60, '2024-01-15');

        $response = $this->actingAs($admin)->get(route('admin.reports.due', ['age' => 'today']));

        $response->assertOk();
        $summary = $response->viewData('summary');
        $this->assertSame(1, $summary['customers']);
        $this->assertEquals(50, $summary['total_due']);
        $response->assertSee('Range Today Customer');
        $response->assertDontSee('Range Old Customer');
    }

    public function test_custom_range_downloads_due_pdf(): void
    {
        $admin = $this->admin();
        $inside = $this->customer('Range Pdf Customer');
        $this->dueOrder($inside, 100, '2024-03-10');

        $response = $this->actingAs($admin)->get(route('admin.reports.due.pdf', [
            'age' => 'custom',
            'date_from' => '2024-03-01',
            'date_to' => '2024-03-31',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }
}
