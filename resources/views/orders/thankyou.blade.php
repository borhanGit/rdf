@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-12">
    <div class="bg-white border border-neutral-200 rounded-xl p-8 text-center">
        <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h1 class="text-2xl font-bold mb-2">Thank You!</h1>
        <p class="text-neutral-600 mb-6">Your order has been placed successfully.</p>

        <div class="bg-neutral-50 rounded-lg p-5 mb-6 text-left space-y-2 text-sm">
            <div class="flex justify-between">
                <span class="text-neutral-500">Order Number</span>
                <span class="font-semibold">{{ $order->order_number }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-neutral-500">Order Total</span>
                <span class="font-semibold">{{ format_price($order->total) }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-neutral-500">Payment Method</span>
                <span class="font-semibold capitalize">{{ $order->payment_method }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-neutral-500">Payment Status</span>
                <span class="font-semibold capitalize {{ $order->payment_status === 'paid' ? 'text-emerald-600' : 'text-amber-600' }}">{{ $order->payment_status }}</span>
            </div>
        </div>

        <div class="flex gap-3 justify-center">
            @if ($order->payment_method === 'sslcommerz' && $order->payment_status !== 'paid')
                <a href="{{ route('checkout.payment', $order) }}" class="bg-orange-500 text-white px-6 py-2.5 rounded-lg text-sm font-semibold hover:bg-orange-600">Pay Now</a>
            @endif
            @auth
                <a href="{{ route('account.dashboard') }}" class="bg-neutral-900 text-white px-6 py-2.5 rounded-lg text-sm font-semibold hover:bg-neutral-700">My Orders</a>
            @endauth
            <a href="{{ route('shop.index') }}" class="border border-neutral-300 px-6 py-2.5 rounded-lg text-sm font-semibold hover:bg-neutral-50">Continue Shopping</a>
        </div>
    </div>
</div>
@endsection
