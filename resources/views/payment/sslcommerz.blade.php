@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-12">
    <div class="bg-white border border-neutral-200 rounded-xl p-8 text-center">
        <div class="w-16 h-16 rounded-full bg-orange-100 text-orange-600 flex items-center justify-center mx-auto mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v9a2 2 0 002 2z"/>
            </svg>
        </div>
        <h1 class="text-2xl font-bold mb-2">Complete Your Payment</h1>
        <p class="text-neutral-600 mb-6">Pay securely for order <span class="font-semibold">{{ $order->order_number }}</span> using card, internet banking or mobile wallet (bKash, Nagad, Rocket).</p>

        <div class="bg-neutral-50 rounded-lg p-5 mb-6 text-left space-y-2 text-sm">
            <div class="flex justify-between">
                <span class="text-neutral-500">Amount Due</span>
                <span class="font-bold text-lg">{{ format_price($order->total) }}</span>
            </div>
        </div>

        @if (session('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm mb-6">{{ session('error') }}</div>
        @endif

        <form method="POST" action="{{ route('payment.sslcommerz.session', $order) }}">
            @csrf
            <button class="w-full brand-gradient text-white rounded-xl py-3.5 font-bold hover:opacity-90">
                Pay {{ format_price($order->total) }} Securely
            </button>
        </form>

        <a href="{{ route('orders.thankyou', $order) }}" class="block text-sm text-neutral-600 mt-4 hover:underline">Skip for now</a>
    </div>
</div>
@endsection
