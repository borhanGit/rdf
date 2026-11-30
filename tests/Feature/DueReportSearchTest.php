<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Due Customers report search (q): filters grouped rows and summary by the
 * linked customer's name/phone or the walk-in order's own name/phone, and
 * combines with the age filter. The PDF link forwards all query params.
 */
class DueReportSearchTest extends TestCase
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
        return User::factory()->create(['is_admin' => true]);
    }

    private function customer(string $name, string $phone): User
    {
        return User::create([
            'name' => $name,
            'email' => 'due-search-'.uniqid().'@test.com',
            'phone' => $phone,
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);
    }

    private function dueOrder(User $customer, float $due, ?string $createdAt = null, ?string $orderPhone = null): Order
    {
        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => $orderPhone ?? $customer->phone,
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_DUE,
            'subtotal' => $due,
            'total' => $due,
            'paid_amount' => 0,
            'due_amount' => $due,
        ]);

        if ($createdAt) {
            Order::whereKey($order->id)->update(['created_at' => Carbon::parse($createdAt)]);
        }

        return $order->fresh();
    }

    private function walkInOrder(string $name, string $phone, float $due): Order
    {
        return Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => null,
            'customer_name' => $name,
            'customer_phone' => $phone,
            'order_type' => Order::TYPE_POS,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_DUE,
            'subtotal' => $due,
            'total' => $due,
            'paid_amount' => 0,
            'due_amount' => $due,
        ]);
    }

    public function test_search_by_name_filters_rows_and_summary(): void
    {
        $admin = $this->admin();
        $alpha = $this->customer('Search Alpha', '01700000001');
        $beta = $this->customer('Search Beta', '01700000002');
        $this->dueOrder($alpha, 300);
        $this->dueOrder($beta, 700);

        $response = $this->actingAs($admin)->get(route('admin.reports.due', ['q' => 'Search Alpha']));

        $response->assertOk();
        $response->assertSee('Search Alpha');
        $response->assertDontSee('Search Beta');

        $summary = $response->viewData('summary');
        $this->assertSame(1, $summary['customers']);
        $this->assertEquals(300, $summary['total_due']);
    }

    public function test_search_by_user_phone_matches_even_when_order_phone_differs(): void
    {
        $admin = $this->admin();
        $target = $this->customer('Phone Target', '01711112222');
        $other = $this->customer('Phone Other', '01733334444');
        $this->dueOrder($target, 250, null, '01999999999');
        $this->dueOrder($other, 450, null, '01888888888');

        $response = $this->actingAs($admin)->get(route('admin.reports.due', ['q' => '01711112222']));

        $response->assertOk();
        $response->assertSee('Phone Target');
        $response->assertDontSee('Phone Other');

        $summary = $response->viewData('summary');
        $this->assertSame(1, $summary['customers']);
        $this->assertEquals(250, $summary['total_due']);
    }

    public function test_search_matches_walk_in_order_records(): void
    {
        $admin = $this->admin();
        $this->walkInOrder('Walk In Buyer', '01998887766', 555);

        $response = $this->actingAs($admin)->get(route('admin.reports.due', ['q' => 'Walk In Buyer']));

        $response->assertOk();
        $response->assertSee('Walk In Buyer');

        $summary = $response->viewData('summary');
        $this->assertSame(1, $summary['customers']);
        $this->assertEquals(555, $summary['total_due']);
    }

    public function test_search_combines_with_age_filter(): void
    {
        $admin = $this->admin();
        $recent = $this->customer('Combo Recent', '01700000003');
        $old = $this->customer('Combo Old', '01700000004');
        $this->dueOrder($recent, 100, now()->toDateString().' 09:00:00');
        $this->dueOrder($old, 200, '2024-04-10');

        $response = $this->actingAs($admin)->get(route('admin.reports.due', [
            'q' => 'Combo',
            'age' => 'today',
        ]));

        $response->assertOk();
        $response->assertSee('Combo Recent');
        $response->assertDontSee('Combo Old');

        $summary = $response->viewData('summary');
        $this->assertSame(1, $summary['customers']);
        $this->assertEquals(100, $summary['total_due']);
    }

    public function test_search_without_matches_returns_empty_summary(): void
    {
        $admin = $this->admin();
        $alpha = $this->customer('Search Alpha', '01700000001');
        $this->dueOrder($alpha, 300);

        $response = $this->actingAs($admin)->get(route('admin.reports.due', ['q' => 'No Such Person']));

        $response->assertOk();
        $response->assertDontSee('Search Alpha');

        $summary = $response->viewData('summary');
        $this->assertSame(0, $summary['customers']);
        $this->assertEquals(0, $summary['total_due']);
    }

    public function test_due_pdf_honours_search_parameter(): void
    {
        $admin = $this->admin();
        $alpha = $this->customer('Search Alpha', '01700000001');
        $this->dueOrder($alpha, 300);

        $response = $this->actingAs($admin)->get(route('admin.reports.due.pdf', ['q' => 'Search Alpha']));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }
}
