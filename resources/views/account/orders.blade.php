@extends('layouts.account')

@section('account-content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight">My Orders</h1>
        <p class="text-sm text-neutral-500 mt-1">Track and manage all your purchases</p>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl p-4 text-sm">{{ session('success') }}</div>
    @endif

    @if (session('errors') && session('errors')->has('message'))
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">{{ session('errors')->get('message') }}</div>
    @endif

    @if ($orders->isEmpty())
        <div class="text-center py-16 bg-white border border-neutral-200 rounded-2xl">
            <p class="text-lg font-semibold text-neutral-500 mb-3">You haven't placed any orders yet</p>
            <a href="{{ route('shop.index') }}" class="inline-block brand-gradient text-white px-6 py-2.5 rounded-xl text-sm font-bold hover:opacity-90">
                Start Shopping
            </a>
        </div>
    @else
        <div class="bg-white border border-neutral-200 rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-neutral-50 text-left text-neutral-500">
                        <tr>
                            <th class="px-4 py-3 font-medium">Order</th>
                            <th class="px-4 py-3 font-medium">Date</th>
                            <th class="px-4 py-3 font-medium">Items</th>
                            <th class="px-4 py-3 font-medium">Total</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($orders as $order)
                            <tr>
                                <td class="px-4 py-3 font-semibold">{{ $order->order_number }}</td>
                                <td class="px-4 py-3 text-neutral-600">{{ $order->created_at->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-neutral-600">{{ $order->items->count() }}</td>
                                <td class="px-4 py-3 font-semibold">{{ format_price($order->total) }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold capitalize
                                        @if ($order->status === 'delivered') bg-emerald-100 text-emerald-700
                                        @elseif ($order->status === 'cancelled') bg-red-100 text-red-700
                                        @elseif ($order->status === 'shipped') bg-blue-100 text-blue-700
                                        @else bg-neutral-100 text-neutral-600 @endif">
                                        {{ $order->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('account.orders.show', $order) }}" class="text-neutral-900 font-medium hover:underline">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="">{{ $orders->links() }}</div>
    @endif
</div>
@endsection
