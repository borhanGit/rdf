<?php

namespace Tests\Feature;

use AmdadulHaq\BdSms\Facades\Sms;
use App\Models\Order;
use App\Models\Setting;
use App\Models\SmsReminder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * sms:send-due-reminders — eligibility rules (§2), anti-double-send,
 * dry-run and low-balance stop (§7 of SMS_IMPLEMENTATION_PLAN.md).
 */
class SendDueRemindersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sms::fake();
    }

    private function enableReminders(): void
    {
        Setting::set('sms_enabled', true);
    }

    private function makeCustomer(?string $phone = '01712345678', bool $remindersOn = true): User
    {
        return User::factory()->create([
            'phone' => $phone,
            'sms_reminders_enabled' => $remindersOn,
        ]);
    }

    private function makeDueOrder(User $customer, float $due, int $daysAgo, array $overrides = []): Order
    {
        $order = Order::create(array_merge([
            'order_number' => 'SMS-'.uniqid(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => 'online',
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => Order::PAYMENT_DUE,
            'subtotal' => $due,
            'total' => $due,
            'paid_amount' => 0,
            'due_amount' => $due,
        ], $overrides));

        $order->forceFill(['created_at' => now()->subDays($daysAgo)])->save();

        return $order;
    }

    public function test_reminders_disabled_by_default(): void
    {
        $this->makeDueOrder($this->makeCustomer(), 1000, 8);

        $this->artisan('sms:send-due-reminders')->assertExitCode(0);

        Sms::assertNothingSent();
        $this->assertDatabaseCount('sms_reminders', 0);
    }

    public function test_sends_first_reminder_to_eligible_customer(): void
    {
        $this->enableReminders();
        $this->makeDueOrder($this->makeCustomer('01712345678'), 1000, 8);

        $this->artisan('sms:send-due-reminders')->assertExitCode(0);

        Sms::assertSent(fn (string $to, string $message) => $to === '8801712345678'
            && str_contains($message, 'Tk 1,000')
            && str_contains($message, (string) config('app.name')));

        $row = SmsReminder::sole();
        $this->assertSame(SmsReminder::STATUS_SENT, $row->status);
        $this->assertSame('log', $row->driver);
        $this->assertSame(1000.0, (float) $row->total_due);
        $this->assertSame('8801712345678', $row->phone);
        $this->assertNotNull($row->sent_at);
        $this->assertGreaterThanOrEqual(1, $row->segments);
    }

    public function test_skips_when_oldest_due_is_too_new(): void
    {
        $this->enableReminders();
        $this->makeDueOrder($this->makeCustomer(), 1000, 3);

        $this->artisan('sms:send-due-reminders')->assertExitCode(0);

        Sms::assertNothingSent();
        $this->assertDatabaseCount('sms_reminders', 0);
    }

    public function test_repeat_gap_blocks_an_immediate_second_run(): void
    {
        $this->enableReminders();
        $this->makeDueOrder($this->makeCustomer(), 1000, 8);

        $this->artisan('sms:send-due-reminders')->assertExitCode(0);
        $this->artisan('sms:send-due-reminders')->assertExitCode(0);

        Sms::assertSentCount(1);
        $this->assertDatabaseCount('sms_reminders', 1);
    }

    public function test_reminder_after_gap_shows_combined_total(): void
    {
        $this->enableReminders();
        $customer = $this->makeCustomer();
        $this->makeDueOrder($customer, 1000, 8);

        $this->artisan('sms:send-due-reminders')->assertExitCode(0);

        // Age the last reminder past the repeat gap, then add a new due order.
        SmsReminder::sole()->forceFill(['created_at' => now()->subDays(8)])->save();
        $this->makeDueOrder($customer, 500, 1);

        $this->artisan('sms:send-due-reminders')->assertExitCode(0);

        Sms::assertSentCount(2);
        Sms::assertSent(fn (string $to, string $message) => str_contains($message, 'Tk 1,500'), 1);
    }

    public function test_fully_paid_customer_is_skipped(): void
    {
        $this->enableReminders();
        $this->makeDueOrder($this->makeCustomer(), 1000, 8, [
            'payment_status' => Order::PAYMENT_PAID,
            'paid_amount' => 1000,
            'due_amount' => 0,
            'status' => Order::STATUS_DELIVERED,
        ]);

        $this->artisan('sms:send-due-reminders')->assertExitCode(0);

        Sms::assertNothingSent();
    }

    public function test_cancelled_order_is_ignored(): void
    {
        $this->enableReminders();
        $this->makeDueOrder($this->makeCustomer(), 1000, 8, [
            'status' => Order::STATUS_CANCELLED,
        ]);

        $this->artisan('sms:send-due-reminders')->assertExitCode(0);

        Sms::assertNothingSent();
    }

    public function test_customer_without_phone_is_skipped(): void
    {
        $this->enableReminders();
        $this->makeDueOrder($this->makeCustomer(null), 1000, 8);
        $this->makeDueOrder($this->makeCustomer('12345'), 500, 8);

        $this->artisan('sms:send-due-reminders')->assertExitCode(0);

        Sms::assertNothingSent();
        $this->assertDatabaseCount('sms_reminders', 0);
    }

    public function test_customer_switch_off_is_skipped(): void
    {
        $this->enableReminders();
        $this->makeDueOrder($this->makeCustomer('01712345678', false), 1000, 8);

        $this->artisan('sms:send-due-reminders')->assertExitCode(0);

        Sms::assertNothingSent();
        $this->assertDatabaseCount('sms_reminders', 0);
    }

    public function test_dry_run_prints_but_sends_nothing(): void
    {
        $this->enableReminders();
        $this->makeDueOrder($this->makeCustomer(), 1000, 8);

        // Artisan::call + direct output assertions: expectsOutputToContain
        // matches one write per expectation, and both substrings share a line.
        Artisan::call('sms:send-due-reminders', ['--dry-run' => true]);
        $output = Artisan::output();

        $this->assertStringContainsString('[dry-run]', $output);
        $this->assertStringContainsString('Tk 1,000', $output);

        Sms::assertNothingSent();
        $this->assertDatabaseCount('sms_reminders', 0);
    }

    public function test_low_balance_stops_the_run(): void
    {
        $this->enableReminders();
        $this->makeDueOrder($this->makeCustomer(), 1000, 8);
        Setting::set('sms_rate_per_sms', 1);
        config(['sms.fake_balance' => 0]);

        $this->artisan('sms:send-due-reminders')->assertExitCode(1);

        Sms::assertNothingSent();
        $this->assertDatabaseCount('sms_reminders', 0);
    }

    public function test_only_active_driver_rows_block_resends(): void
    {
        $this->enableReminders();
        $customer = $this->makeCustomer();
        $this->makeDueOrder($customer, 1000, 8);

        // A recent reminder from a different (previously active) driver
        // must not block the currently active `log` driver.
        SmsReminder::create([
            'customer_id' => $customer->id,
            'phone' => '8801712345678',
            'total_due' => 1000,
            'message' => 'old driver row',
            'segments' => 1,
            'status' => SmsReminder::STATUS_SENT,
            'driver' => 'bulksmsbd',
            'sent_at' => now(),
        ]);

        $this->artisan('sms:send-due-reminders')->assertExitCode(0);

        Sms::assertSentCount(1);
        $this->assertDatabaseCount('sms_reminders', 2);
    }
}
