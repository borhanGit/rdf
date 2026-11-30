<?php

namespace App\Services;

use App\Models\GatewayTransaction;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * SSLCommerz hosted-checkout integration (session create + server-side
 * verification). The browser return/IPN payload is NEVER trusted: every
 * payment decision is re-verified against SSLCommerz's validation API
 * (verify-first). Gateway money never touches the cash ledger — the
 * cashbox records POS sales only (AGENTS.md §10).
 */
class SslCommerzService
{
    const SANDBOX_BASE = 'https://sandbox.sslcommerz.com';

    const LIVE_BASE = 'https://securepay.sslcommerz.com';

    public function enabled(): bool
    {
        $methods = collect(explode(',', Setting::get('payment_methods', '')))
            ->map(fn ($m) => trim($m))->filter();

        return $methods->contains('sslcommerz')
            && Setting::get('sslcommerz_store_id', '') !== '';
    }

    public function baseUrl(): string
    {
        $sandbox = Setting::get('sslcommerz_sandbox', '1');

        return in_array((string) $sandbox, ['1', 'true'], true)
            ? self::SANDBOX_BASE
            : self::LIVE_BASE;
    }

    /**
     * Create a hosted-checkout session and return the gateway page URL.
     * Throws RuntimeException when the gateway rejects the session.
     */
    public function createSession(Order $order): string
    {
        $response = Http::timeout(20)->asForm()->post($this->baseUrl().'/gwprocess/v4/api.php', [
            'store_id' => Setting::get('sslcommerz_store_id', ''),
            'store_passwd' => Setting::get('sslcommerz_store_passwd', ''),
            'total_amount' => (float) $order->total,
            'currency' => strtoupper(Setting::get('currency', 'BDT')),
            'tran_id' => $order->order_number,
            'success_url' => route('payment.sslcommerz.success', $order),
            'fail_url' => route('payment.sslcommerz.fail', $order),
            'cancel_url' => route('payment.sslcommerz.cancel', $order),
            'ipn_url' => route('payment.sslcommerz.ipn'),
            'cus_name' => $order->customer_name ?: 'Customer',
            'cus_email' => $order->customer_email ?: 'customer@example.com',
            'cus_add1' => $order->shipping_address ?: 'N/A',
            'cus_city' => 'N/A',
            'cus_country' => 'BAN',
            'cus_phone' => $order->customer_phone ?: 'N/A',
            'shipping_method' => $order->is_delivery_free ? 'NO' : 'Courier',
            // Shipping block — required by SSLCommerz whenever a courier
            // method is used (missing ship_* → "Invalid Information").
            'ship_name' => $order->customer_name ?: 'Customer',
            'ship_add1' => $order->shipping_address ?: 'N/A',
            'ship_city' => $order->district?->name ?: 'N/A',
            'ship_state' => $order->division?->name ?: 'N/A',
            'ship_postcode' => '1000',
            'ship_country' => 'BAN',
            'product_name' => 'Order '.$order->order_number,
            'product_category' => 'General',
            'product_profile' => 'general',
            'emi_enabled' => 0,
            'value_a' => $order->id,
        ]);

        $data = $response->json();

        if (! is_array($data)
            || ($data['status'] ?? '') !== 'SUCCESS'
            || empty($data['GatewayPageURL'])) {
            throw new RuntimeException(
                (string) ($data['failedreason'] ?? $data['status'] ?? 'Unable to start SSLCommerz payment.')
            );
        }

        // Audit trail: the attempt exists even if the customer never returns.
        GatewayTransaction::create([
            'order_id' => $order->id,
            'method' => 'sslcommerz',
            'tran_id' => $order->order_number,
            'amount' => (float) $order->total,
            'currency' => strtoupper(Setting::get('currency', 'BDT')),
            'status' => GatewayTransaction::STATUS_PENDING,
            'payload' => ['sessionkey' => $data['sessionkey'] ?? null],
        ]);

        return $data['GatewayPageURL'];
    }

    /**
     * Re-verify a val_id against the SSLCommerz validation API. Returns true
     * when VALID and the amount/tran_id/order match this order (order is then
     * marked paid), otherwise false. Idempotent: an already-paid order always
     * returns true without re-marking. Never trusts the browser payload —
     * $payload must come from validate() when supplied.
     */
    public function settleFromValId(Order $order, string $valId, ?array $payload = null): bool
    {
        $payload ??= $this->validate($valId);

        $valid = $payload !== null
            && in_array($payload['status'] ?? '', ['VALID', 'VALIDATED'], true)
            && (string) ($payload['tran_id'] ?? '') === $order->order_number
            && abs((float) ($payload['amount'] ?? 0) - (float) $order->total) < 0.01
            && (isset($payload['value_a']) ? (string) $payload['value_a'] === (string) $order->id : true);

        $failedStatus = in_array($payload['status'] ?? '', ['FAILED', 'CANCELLED', 'UNATTEMPTED'], true);

        return DB::transaction(function () use ($order, $valId, $payload, $valid, $failedStatus) {
            /** @var Order $fresh */
            $fresh = Order::lockForUpdate()->findOrFail($order->id);

            if ($fresh->payment_status === Order::PAYMENT_PAID) {
                return true;
            }

            $status = $valid
                ? GatewayTransaction::STATUS_VALID
                : ($payload === null || $failedStatus
                    ? GatewayTransaction::STATUS_FAILED
                    : GatewayTransaction::STATUS_INVALID);

            $this->record($fresh, $status, $valId, $payload);

            if (! $valid) {
                return false;
            }

            $fresh->update([
                'payment_status' => Order::PAYMENT_PAID,
                'paid_amount' => $fresh->total,
                'due_amount' => 0,
                'paid_at' => now(),
                'transaction_id' => (string) ($payload['bank_tran_id'] ?? $valId),
            ]);

            return true;
        });
    }

    /**
     * IPN handler: resolve the order from the server-verified payload's
     * tran_id (never from the untrusted request), then settle idempotently.
     */
    public function settleIpn(string $valId): void
    {
        $payload = $this->validate($valId);

        if ($payload === null) {
            return;
        }

        $order = Order::where('order_number', (string) ($payload['tran_id'] ?? ''))->first();

        if ($order === null) {
            return;
        }

        $this->settleFromValId($order, $valId, $payload);
    }

    /**
     * Record an unsuccessful gateway attempt (fail/cancel return) without
     * ever changing the order's payment state.
     */
    public function recordFailed(Order $order, ?string $valId = null, ?array $payload = null): void
    {
        $this->record($order, GatewayTransaction::STATUS_FAILED, $valId, $payload);
    }

    protected function validate(string $valId): ?array
    {
        try {
            $response = Http::timeout(15)->get($this->baseUrl().'/validator/api/validationserverAPI.php', [
                'val_id' => $valId,
                'store_id' => Setting::get('sslcommerz_store_id', ''),
                'store_passwd' => Setting::get('sslcommerz_store_passwd', ''),
                'format' => 'json',
                'v' => 1,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        $data = $response->json();

        return is_array($data) ? $data : null;
    }

    protected function record(Order $order, string $status, ?string $valId, ?array $payload): GatewayTransaction
    {
        return GatewayTransaction::create([
            'order_id' => $order->id,
            'method' => 'sslcommerz',
            'tran_id' => $order->order_number,
            'bank_tran_id' => $payload['bank_tran_id'] ?? null,
            'val_id' => $valId,
            'amount' => (float) $order->total,
            'currency' => strtoupper(Setting::get('currency', 'BDT')),
            'status' => $status,
            'payload' => $payload,
            'validated_at' => $status === GatewayTransaction::STATUS_FAILED ? null : now(),
        ]);
    }
}
