<?php

namespace App\Services;

use AmdadulHaq\BdSms\Facades\Sms;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SmsService
{
    public const DEFAULT_TEMPLATE = 'Dear {customer_name}, your due at {shop_name} is Tk {total_due}. Please pay soon. Thanks.';

    /**
     * GSM-7 basic printable charset (the characters our templates use).
     * Anything outside it — e.g. ৳ or Bangla letters — forces Unicode.
     */
    private const GSM_BASIC = " \n!\"#$%&'()*+,-./0123456789:;<=>?@ABCDEFGHIJKLMNOPQRSTUVWXYZ[\\]^_abcdefghijklmnopqrstuvwxyz{|}~";

    /**
     * Normalize a Bangladeshi number to 8801XXXXXXXXX.
     * Accepts 01XXXXXXXXX, 8801XXXXXXXXX, +8801XXXXXXXXX (spaces/dashes ok).
     * Returns null unless the result matches ^8801[3-9]\d{8}$.
     */
    public function normalizePhone(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '88'.$digits;
        }

        return preg_match('/^8801[3-9]\d{8}$/', $digits) ? $digits : null;
    }

    /**
     * Send one SMS. Returns success flag + error message (the package
     * driver reports gateway acceptance as a bool and logs details itself).
     *
     * @return array{success: bool, error: string|null}
     */
    public function send(string $phone, string $message): array
    {
        try {
            $accepted = Sms::send($phone, $message);

            return ['success' => $accepted, 'error' => $accepted ? null : 'Gateway rejected the message.'];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Remaining prepaid balance. With the log driver the fake balance
     * from config is returned and flagged as test mode.
     *
     * @return array{balance: float|null, test_mode: bool}
     */
    public function getBalance(): array
    {
        if (config('sms.default') === 'log') {
            $fake = config('sms.fake_balance');

            return ['balance' => $fake === null ? null : (float) $fake, 'test_mode' => true];
        }

        $balance = Cache::remember('sms.balance', now()->addMinutes(5), function () {
            $fresh = Sms::balance();
            Cache::put('sms.balance_checked_at', now()->toDateTimeString(), now()->addMinutes(5));

            return $fresh;
        });

        return ['balance' => $balance, 'test_mode' => false];
    }

    /**
     * Drop the cached balance so the next check hits the gateway.
     */
    public function refreshBalance(): void
    {
        Cache::forget('sms.balance');
        Cache::forget('sms.balance_checked_at');
    }

    /**
     * Active gateway driver + whether its credentials are configured.
     *
     * @return array{driver: string, configured: bool}
     */
    public function gatewayStatus(): array
    {
        $driver = (string) config('sms.default');

        if ($driver === 'log') {
            return ['driver' => 'log', 'configured' => false];
        }

        $config = (array) config('sms.drivers.'.$driver, []);

        foreach (['api_key', 'api_token', 'token', 'url', 'username'] as $key) {
            if (filled($config[$key] ?? null)) {
                return ['driver' => $driver, 'configured' => true];
            }
        }

        return ['driver' => $driver, 'configured' => false];
    }

    /**
     * Number of SMS segments: 160 chars for plain GSM text (153 when
     * split), ~70 for Unicode (67 when split).
     */
    public function segmentCount(string $text): int
    {
        if ($text === '') {
            return 1;
        }

        if ($this->isGsm($text)) {
            $length = strlen($text);

            return $length <= 160 ? 1 : (int) ceil(($length - 160) / 153) + 1;
        }

        $length = mb_strlen($text, 'UTF-8');

        return $length <= 70 ? 1 : (int) ceil(($length - 70) / 67) + 1;
    }

    private function isGsm(string $text): bool
    {
        foreach (mb_str_split($text) as $char) {
            if (! str_contains(self::GSM_BASIC, $char)) {
                return false;
            }
        }

        return true;
    }
}
