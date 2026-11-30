<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\Staff;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SmsSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The test-SMS route is throttled 3/min; reset between tests.
        Cache::flush();
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function staffWith(string ...$permissions): User
    {
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        $role = Role::create(['name' => 'SmsStaff-'.uniqid()]);
        $role->syncPermissions($permissions);

        $user = User::factory()->create(['is_admin' => false]);
        Staff::create(['user_id' => $user->id, 'role_id' => $role->id]);
        $user->assignRole($role);

        return $user;
    }

    public function test_sms_tab_renders_for_admin(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.settings.index', ['tab' => 'sms']))
            ->assertOk()
            ->assertSee('SMS Reminders')
            ->assertSee('SMS Due Reminders')
            ->assertSee('Message template')
            ->assertSee('How reminders work')
            ->assertSee('Send test SMS');
    }

    public function test_save_sms_settings_persists_all_values(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.settings.sms.update'), [
                'sms_enabled' => '1',
                'sms_first_reminder_days' => 15,
                'sms_repeat_days' => 30,
                'sms_template' => 'Hi {customer_name}, due at {shop_name} is {total_due}.',
                'sms_rate_per_sms' => '0.65',
                'sms_low_balance_alert' => 50,
            ])
            ->assertRedirect(route('admin.settings.index', ['tab' => 'sms']));

        $this->assertTrue((bool) filter_var(Setting::get('sms_enabled'), FILTER_VALIDATE_BOOLEAN));
        $this->assertSame(15, (int) Setting::get('sms_first_reminder_days'));
        $this->assertSame(30, (int) Setting::get('sms_repeat_days'));
        $this->assertSame('Hi {customer_name}, due at {shop_name} is {total_due}.', Setting::get('sms_template'));
        $this->assertSame('0.65', (string) Setting::get('sms_rate_per_sms'));
        $this->assertSame(50, (int) Setting::get('sms_low_balance_alert'));
    }

    public function test_unchecking_the_master_switch_stores_off(): void
    {
        Setting::set('sms_enabled', true);

        $this->actingAs($this->admin())
            ->post(route('admin.settings.sms.update'), [
                'sms_first_reminder_days' => 7,
                'sms_repeat_days' => 7,
                'sms_template' => SmsService::DEFAULT_TEMPLATE,
            ])
            ->assertRedirect(route('admin.settings.index', ['tab' => 'sms']));

        $this->assertFalse((bool) filter_var(Setting::get('sms_enabled'), FILTER_VALIDATE_BOOLEAN));
    }

    public function test_invalid_values_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.settings.index', ['tab' => 'sms']))
            ->post(route('admin.settings.sms.update'), [
                'sms_first_reminder_days' => 9,
                'sms_repeat_days' => 9,
                'sms_template' => '',
                'sms_rate_per_sms' => '-1',
            ])
            ->assertRedirect(route('admin.settings.index', ['tab' => 'sms']))
            ->assertSessionHasErrors([
                'sms_first_reminder_days',
                'sms_repeat_days',
                'sms_template',
                'sms_rate_per_sms',
            ]);

        $this->assertNull(Setting::get('sms_template'));
    }

    public function test_update_requires_update_settings_permission(): void
    {
        $staff = $this->staffWith('view_settings');

        $this->actingAs($staff)
            ->post(route('admin.settings.sms.update'), [
                'sms_first_reminder_days' => 7,
                'sms_repeat_days' => 7,
                'sms_template' => SmsService::DEFAULT_TEMPLATE,
            ])
            ->assertForbidden();
    }

    public function test_test_sms_is_rejected_for_non_admin(): void
    {
        $staff = $this->staffWith('view_settings', 'update_settings');

        $this->actingAs($staff)
            ->post(route('admin.settings.sms.test'), ['phone' => '01712345678'])
            ->assertForbidden();
    }

    public function test_test_sms_sends_in_log_mode(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.settings.sms.test'), ['phone' => '01712345678'])
            ->assertRedirect(route('admin.settings.index', ['tab' => 'sms']))
            ->assertSessionHas('success');

        $this->assertStringContainsString('Test SMS sent', (string) session('success'));
    }

    public function test_test_sms_rejects_garbage_phone(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.settings.sms.test'), ['phone' => 'abc'])
            ->assertSessionHasErrors('phone');
    }

    public function test_refresh_balance_returns_success_in_log_mode(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.settings.sms.balance'))
            ->assertRedirect(route('admin.settings.index', ['tab' => 'sms']))
            ->assertSessionHas('success');
    }

    public function test_customer_edit_switch_saves_both_states(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['is_admin' => false, 'phone' => '01712345678']);

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer->id), [
                'name' => $customer->name,
                'phone' => $customer->phone,
                'sms_reminders_enabled' => '1',
            ])
            ->assertRedirect(route('admin.customers.show', $customer->id));

        $this->assertTrue($customer->fresh()->sms_reminders_enabled);

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer->id), [
                'name' => $customer->name,
                'phone' => $customer->phone,
            ])
            ->assertRedirect(route('admin.customers.show', $customer->id));

        $this->assertFalse($customer->fresh()->sms_reminders_enabled);
    }
}
