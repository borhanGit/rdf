<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Setting;
use App\Models\SmsReminder;
use App\Models\User;
use App\Services\SmsService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendDueReminders extends Command
{
    protected $signature = 'sms:send-due-reminders {--dry-run : List eligible customers without sending}';

    protected $description = 'Send SMS reminders to customers with outstanding dues';

    public function handle(SmsService $sms): int
    {
        if (! filter_var(Setting::get('sms_enabled'), FILTER_VALIDATE_BOOLEAN)) {
            $this->info('SMS reminders are disabled in Settings.');

            return self::SUCCESS;
        }

        $firstDays = (int) Setting::get('sms_first_reminder_days', 7);
        $repeatDays = (int) Setting::get('sms_repeat_days', 7);
        $template = (string) Setting::get('sms_template', SmsService::DEFAULT_TEMPLATE);
        $rate = (float) Setting::get('sms_rate_per_sms', 0);
        $driver = (string) config('sms.default');
        $dryRun = (bool) $this->option('dry-run');

        [$eligible, $skipped] = $this->eligibleCustomers($sms, $firstDays, $repeatDays, $driver);

        if ($eligible === []) {
            $this->info('No eligible customers. '.$this->skipSummary($skipped));

            return self::SUCCESS;
        }

        $balance = $sms->getBalance();
        $estimatedCost = count($eligible) * $rate;

        if ($balance['balance'] !== null && $rate > 0 && $estimatedCost > $balance['balance']) {
            Log::error('SMS reminders stopped: balance too low.', [
                'balance' => $balance['balance'],
                'estimated_cost' => $estimatedCost,
                'eligible' => count($eligible),
            ]);
            $this->error(sprintf(
                'Balance %.2f is below the estimated cost %.2f for %d SMS. Nothing was sent.',
                $balance['balance'],
                $estimatedCost,
                count($eligible)
            ));

            if (! $dryRun) {
                return self::FAILURE;
            }
        }

        $sent = 0;
        $failed = 0;

        foreach ($eligible as $item) {
            $message = $this->renderTemplate($template, $item['customer']->name, $item['total_due']);

            if ($dryRun) {
                $this->line(sprintf(
                    '[dry-run] %s (%s): Tk %s',
                    $item['customer']->name,
                    $item['phone'],
                    number_format($item['total_due'])
                ));

                continue;
            }

            $row = SmsReminder::create([
                'customer_id' => $item['customer']->id,
                'phone' => $item['phone'],
                'total_due' => $item['total_due'],
                'message' => $message,
                'segments' => $sms->segmentCount($message),
                'status' => SmsReminder::STATUS_QUEUED,
                'driver' => $driver,
            ]);

            $result = $sms->send($item['phone'], $message);

            if ($result['success']) {
                $row->update(['status' => SmsReminder::STATUS_SENT, 'sent_at' => now()]);
                $sent++;
            } else {
                $row->update(['status' => SmsReminder::STATUS_FAILED, 'error' => $result['error']]);
                $failed++;
            }
        }

        $this->info(sprintf(
            'Eligible: %d, sent: %d, failed: %d. %s',
            count($eligible),
            $sent,
            $failed,
            $this->skipSummary($skipped)
        ));

        if ($failed > 0) {
            Log::error('SMS due reminders run had failures.', [
                'eligible' => count($eligible),
                'sent' => $sent,
                'failed' => $failed,
            ]);
        }

        return self::SUCCESS;
    }

    /**
     * Customers with due orders that pass every rule (§2 of the plan),
     * plus a skip counter per reason.
     *
     * @return array{0: array<int, array{customer: User, total_due: float, phone: string}>, 1: array<string, int>}
     */
    private function eligibleCustomers(SmsService $sms, int $firstDays, int $repeatDays, string $driver): array
    {
        $groups = Order::query()
            ->whereIn('payment_status', [Order::PAYMENT_DUE, Order::PAYMENT_PARTIAL])
            ->where('due_amount', '>', 0)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM(due_amount) as total_due, MIN(created_at) as oldest_due_at')
            ->get();

        $customers = User::whereIn('id', $groups->pluck('user_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $skipped = ['switch_off' => 0, 'not_due_yet' => 0, 'recent' => 0, 'no_phone' => 0, 'no_customer' => 0];
        $eligible = [];

        foreach ($groups as $group) {
            $customer = $group->user_id === null ? null : $customers->get($group->user_id);

            if (! $customer) {
                $skipped['no_customer']++;

                continue;
            }

            if (! $customer->sms_reminders_enabled) {
                $skipped['switch_off']++;

                continue;
            }

            if (Carbon::parse($group->oldest_due_at)->gt(now()->subDays($firstDays))) {
                $skipped['not_due_yet']++;

                continue;
            }

            $recentReminder = SmsReminder::where('customer_id', $customer->id)
                ->where('driver', $driver)
                ->whereIn('status', [SmsReminder::STATUS_QUEUED, SmsReminder::STATUS_SENT])
                ->where('created_at', '>=', now()->subDays($repeatDays))
                ->exists();

            if ($recentReminder) {
                $skipped['recent']++;

                continue;
            }

            $phone = $sms->normalizePhone($customer->phone);

            if ($phone === null) {
                $skipped['no_phone']++;

                continue;
            }

            $eligible[] = [
                'customer' => $customer,
                'total_due' => (float) $group->total_due,
                'phone' => $phone,
            ];
        }

        return [$eligible, $skipped];
    }

    private function renderTemplate(string $template, string $customerName, float $totalDue): string
    {
        return str_replace(
            ['{customer_name}', '{shop_name}', '{total_due}'],
            [$customerName, (string) Setting::get('site_name', config('app.name')), number_format($totalDue)],
            $template
        );
    }

    private function skipSummary(array $skipped): string
    {
        $parts = [];

        foreach ($skipped as $reason => $count) {
            if ($count > 0) {
                $parts[] = $reason.': '.$count;
            }
        }

        return $parts === [] ? 'Skipped: 0' : 'Skipped — '.implode(', ', $parts);
    }
}
