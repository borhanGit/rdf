<?php

namespace App\Http\Controllers;

use App\Http\Requests\SslCommerzReturnRequest;
use App\Models\Order;
use App\Services\SslCommerzService;
use RuntimeException;

class SslCommerzController extends Controller
{
    /**
     * Start a hosted-checkout session and redirect the customer to the
     * SSLCommerz payment page.
     */
    public function session(Order $order, SslCommerzService $gateway)
    {
        if ($order->payment_method !== 'sslcommerz' || $order->payment_status === Order::PAYMENT_PAID) {
            return redirect()->route('orders.thankyou', ['order' => $order->id]);
        }

        if (! $gateway->enabled()) {
            return redirect()->route('checkout.payment', ['order' => $order->id])
                ->with('error', 'Online payment is not configured. Please contact the store.');
        }

        try {
            return redirect($gateway->createSession($order));
        } catch (RuntimeException $e) {
            $gateway->recordFailed($order);

            return redirect()->route('checkout.payment', ['order' => $order->id])
                ->with('error', 'Could not start payment: '.$e->getMessage());
        }
    }

    /**
     * Browser return after payment — verify the val_id server-side before
     * the order is ever marked paid.
     */
    public function success(SslCommerzReturnRequest $request, Order $order, SslCommerzService $gateway)
    {
        $paid = $gateway->settleFromValId($order, $request->validated('val_id'));

        if ($paid) {
            return redirect()->route('orders.thankyou', ['order' => $order->id]);
        }

        return redirect()->route('checkout.payment', ['order' => $order->id])
            ->with('error', 'Payment was not verified. You can try again — you were not charged twice.');
    }

    public function fail(Order $order, SslCommerzService $gateway)
    {
        $gateway->recordFailed($order, request()->query('val_id'));

        return redirect()->route('checkout.payment', ['order' => $order->id])
            ->with('error', 'Payment failed. Please try again.');
    }

    public function cancel(Order $order, SslCommerzService $gateway)
    {
        $gateway->recordFailed($order, request()->query('val_id'));

        return redirect()->route('checkout.payment', ['order' => $order->id])
            ->with('error', 'Payment was cancelled.');
    }

    /**
     * IPN backup — never trusts the payload; re-validates against the
     * SSLCommerz validation API. Idempotent, CSRF-exempt, throttled.
     */
    public function ipn(SslCommerzReturnRequest $request, SslCommerzService $gateway)
    {
        $gateway->settleIpn($request->validated('val_id'));

        return response('OK', 200);
    }
}
