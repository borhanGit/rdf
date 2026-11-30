<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\SmsReminder;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SmsLogPageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function staffWith(string ...$permissions): User
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        $role = Role::create(['name' => 'LogStaff-'.uniqid()]);
        $role->syncPermissions($permissions);

        $user = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $user->id, 'role_id' => $role->id]);
        $user->assignRole($role);

        return $user;
    }

    private function reminder(User $customer, string $status, array $extra = []): SmsReminder
    {
        return SmsReminder::create(array_merge([
            'customer_id' => $customer->id,
            'phone' => $customer->phone,
            'total_due' => 1200,
            'message' => 'Dear '.$customer->name.', please pay your due.',
            'segments' => 1,
            'status' => $status,
            'driver' => 'log',
            'sent_at' => $status === SmsReminder::STATUS_SENT ? now() : null,
        ], $extra));
    }

    public function test_log_page_requires_permission(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.sms-logs.index'))
            ->assertOk();

        $outsider = $this->staffWith('view_settings');
        $this->actingAs($outsider)
            ->get(route('admin.sms-logs.index'))
            ->assertForbidden();
    }

    public function test_sidebar_link_only_shows_with_permission(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.sms-logs.index'))
            ->assertOk()
            ->assertSee('SMS Log');

        $outsider = $this->staffWith('view_settings');
        $this->actingAs($outsider)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertDontSee('SMS Log');
    }

    public function test_log_tab_lists_reminders_with_status_filter(): void
    {
        $customer = User::factory()->create(['phone' => '01711111111']);
        $sent = $this->reminder($customer, SmsReminder::STATUS_SENT);
        $failed = $this->reminder($customer, SmsReminder::STATUS_FAILED, ['error' => 'insufficient balance']);

        $this->actingAs($this->admin())
            ->get(route('admin.sms-logs.index'))
            ->assertOk()
            ->assertSee($sent->phone)
            ->assertSee('insufficient balance')
            ->assertSee('sent')
            ->assertSee('failed');

        $this->actingAs($this->admin())
            ->get(route('admin.sms-logs.index', ['tab' => 'log', 'status' => 'failed']))
            ->assertOk()
            ->assertSee('insufficient balance');

        $this->actingAs($this->admin())
            ->get(route('admin.sms-logs.index', ['tab' => 'log', 'q' => '01711111111']))
            ->assertOk()
            ->assertSee($customer->phone);
    }

    public function test_not_sent_tab_shows_failed_and_never_attempted(): void
    {
        // Has a failed attempt → shows under "Failed sends".
        $attempted = User::factory()->create(['phone' => '01722222222']);
        $this->reminder($attempted, SmsReminder::STATUS_FAILED, ['error' => 'gateway timeout']);

        // Due + enabled + never attempted → shows under "Never attempted".
        $never = User::factory()->create([
            'phone' => '01733333333',
            'is_admin' => false,
            'sms_reminders_enabled' => true,
        ]);
        $this->dueOrderFor($never, 1500);

        // Due but reminders switched off → must not appear.
        $disabled = User::factory()->create([
            'phone' => '01744444444',
            'is_admin' => false,
            'sms_reminders_enabled' => false,
        ]);
        $this->dueOrderFor($disabled, 900);

        $this->actingAs($this->admin())
            ->get(route('admin.sms-logs.index', ['tab' => 'not-sent']))
            ->assertOk()
            ->assertSee('gateway timeout')
            ->assertSee($never->phone)
            ->assertSee('1,500')
            ->assertDontSee($disabled->phone);
    }

    public function test_never_attempted_excludes_customers_with_history(): void
    {
        $customer = User::factory()->create([
            'phone' => '01755555555',
            'is_admin' => false,
            'sms_reminders_enabled' => true,
        ]);
        $this->dueOrderFor($customer, 700);
        $this->reminder($customer, SmsReminder::STATUS_SENT);

        $this->actingAs($this->admin())
            ->get(route('admin.sms-logs.index', ['tab' => 'not-sent']))
            ->assertOk()
            ->assertDontSee($customer->phone);
    }

    private function dueOrderFor(User $customer, float $due): Order
    {
        return Order::create([
            'order_number' => 'ORD-'.uniqid(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'subtotal' => $due,
            'discount' => 0,
            'cod_charge' => 0,
            'total' => $due,
            'paid_amount' => 0,
            'due_amount' => $due,
            'payment_method' => 'cash',
            'payment_status' => Order::PAYMENT_DUE,
            'status' => 'processing',
            'order_type' => Order::TYPE_ONLINE,
            'source' => 'admin',
        ]);
    }
}
