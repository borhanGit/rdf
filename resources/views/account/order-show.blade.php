@extends('layouts.account')

@section('account-content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold">{{ $order->order_number }}</h1>
            <p class="text-sm text-neutral-500 mt-1">Placed on {{ $order->created_at->format('M d, Y \a\t g:i A') }}</p>
        </div>
        <span class="px-3 py-1 rounded-full text-sm font-semibold capitalize
            @if ($order->status === 'delivered') bg-emerald-100 text-emerald-700
            @elseif ($order->status === 'cancelled') bg-red-100 text-red-700
            @elseif ($order->status === 'shipped') bg-blue-100 text-blue-700
            @else bg-neutral-100 text-neutral-600 @endif">
            {{ $order->status }}
        </span>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl p-4 text-sm">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">{{ $errors->first() }}</div>
    @endif

    <div class="grid md:grid-cols-3 gap-4">
        <div class="bg-white border border-neutral-200 rounded-xl p-5">
            <h3 class="font-semibold text-sm text-neutral-500 mb-2">Shipping Address</h3>
            <p class="text-sm">{{ $order->customer_name }}</p>
            <p class="text-sm text-neutral-600 mt-1">{{ $order->shipping_address }}</p>
            @if ($order->customer_phone)
                <p class="text-sm text-neutral-600 mt-1">Phone: {{ $order->customer_phone }}</p>
            @endif
        </div>
        <div class="bg-white border border-neutral-200 rounded-xl p-5">
            <h3 class="font-semibold text-sm text-neutral-500 mb-2">Payment</h3>
            <p class="text-sm capitalize">Method: {{ $order->payment_method }}</p>
            <p class="text-sm text-neutral-600 mt-1 capitalize">Status: {{ $order->payment_status }}</p>
        </div>
        <div class="bg-white border border-neutral-200 rounded-xl p-5">
            <h3 class="font-semibold text-sm text-neutral-500 mb-2">Order Summary</h3>
            <div class="space-y-1 text-sm">
                <div class="flex justify-between"><span class="text-neutral-600">Subtotal</span><span>{{ format_price($order->subtotal) }}</span></div>
                @if ($order->discount > 0)
                    <div class="flex justify-between"><span class="text-neutral-600">Discount</span><span>-{{ format_price($order->discount) }}</span></div>
                @endif
                @if ($order->cod_charge > 0)
                    <div class="flex justify-between"><span class="text-neutral-600">Cash on Delivery Fee{{ $order->delivery_area ? ' ('.($order->delivery_area === 'outside' ? 'Outside' : 'Inside').' Dhaka)' : '' }}</span><span>{{ format_price($order->cod_charge) }}</span></div>
                @endif
                <div class="flex justify-between font-bold border-t border-neutral-100 pt-2"><span>Total</span><span>{{ format_price($order->total) }}</span></div>
            </div>
        </div>
    </div>

    <div class="bg-white border border-neutral-200 rounded-xl overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-neutral-50 text-left text-neutral-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Product</th>
                    <th class="px-4 py-3 font-medium">Price</th>
                    <th class="px-4 py-3 font-medium">Qty</th>
                    <th class="px-4 py-3 font-medium text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @foreach ($order->items as $item)
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $item->product_name }}</p>
                            @if ($item->variant)
                                <span class="inline-block mt-0.5 bg-neutral-100 text-neutral-600 text-[10px] font-medium px-1.5 py-0.5 rounded-full">{{ $item->variant }}</span>
                            @endif
                            @if ($item->product_sku)
                                <p class="text-xs text-neutral-500">SKU: {{ $item->product_sku }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ format_price($item->unit_price) }}</td>
                        <td class="px-4 py-3">{{ format_quantity($item->quantity) }}</td>
                        <td class="px-4 py-3 text-right font-semibold">{{ format_price($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if (in_array($order->status, ['pending', 'placed']))
        <form method="POST" action="{{ route('account.orders.cancel', $order) }}" onsubmit="return confirm('Cancel this order?')">
            @csrf
            <button class="text-red-600 text-sm font-medium hover:underline">Cancel Order</button>
        </form>
    @endif

    <a href="{{ route('account.dashboard') }}" class="inline-block text-sm text-neutral-600 hover:underline">← Back to orders</a>
</div>
@endsection
