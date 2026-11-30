@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-12">
    <div class="bg-white border border-neutral-200 rounded-xl p-8 text-center">
        <div class="w-16 h-16 rounded-full bg-neutral-900 text-white flex items-center justify-center mx-auto mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h2m4 0h6M5 6h14a1 1 0 011 1v10a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1z"/>
            </svg>
        </div>
        <h1 class="text-2xl font-bold mb-2">Complete Your Payment</h1>
        <p class="text-neutral-600 mb-6">Pay securely with Stripe to confirm your order <span class="font-semibold">{{ $order->order_number }}</span>.</p>

        <div class="bg-neutral-50 rounded-lg p-5 mb-6 text-left space-y-2 text-sm">
            <div class="flex justify-between">
                <span class="text-neutral-500">Amount Due</span>
                <span class="font-bold text-lg">{{ format_price($order->total) }}</span>
            </div>
        </div>

        @if (session('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm mb-6">{{ session('error') }}</div>
        @endif

        <form method="POST" action="{{ route('payment.stripe.session', $order) }}">
            @csrf
            <button class="w-full bg-blue-600 text-white rounded-lg py-3 font-semibold hover:bg-blue-700">
                Pay {{ format_price($order->total) }} with Card
            </button>
        </form>

        <a href="{{ route('orders.thankyou', $order) }}" class="block text-sm text-neutral-600 mt-4 hover:underline">Skip for now</a>
    </div>
</div>
@endsection
