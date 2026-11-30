<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Stripe\Checkout\Session as StripeSession;
use Stripe\Stripe;

class PaymentController extends Controller
{
    public function pay(Order $order)
    {
        $view = $order->payment_method === 'sslcommerz' ? 'payment.sslcommerz' : 'payment.stripe';

        return view($view, compact('order'));
    }

    public function stripeSession(Request $request, Order $order)
    {
        Stripe::setApiKey(setting('stripe_secret'));

        $session = StripeSession::create([
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => strtolower(config('app.currency', 'bdt')),
                    'product_data' => [
                        'name' => 'Order '.$order->order_number,
                    ],
                    'unit_amount' => (int) round($order->total * 100),
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'success_url' => route('payment.stripe.success', ['order' => $order->id]),
            'cancel_url' => route('payment.stripe.cancel', ['order' => $order->id]),
        ]);

        return redirect($session->url);
    }

    public function stripeSuccess(Request $request, Order $order)
    {
        if ($order->payment_status !== Order::PAYMENT_PAID) {
            $order->update([
                'payment_status' => Order::PAYMENT_PAID,
                'status' => Order::STATUS_CONFIRMED,
                'transaction_id' => $request->input('session_id'),
                'paid_at' => now(),
            ]);
        }

        return redirect()->route('orders.thankyou', ['order' => $order->id]);
    }

    public function stripeCancel(Order $order)
    {
        return redirect()->route('checkout.payment', ['order' => $order->id])
            ->with('error', 'Payment was cancelled.');
    }
}
