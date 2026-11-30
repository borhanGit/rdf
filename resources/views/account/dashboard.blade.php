@extends('layouts.account')

@section('account-content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight">Dashboard</h1>
        <p class="text-sm text-neutral-500 mt-1">Welcome back, {{ strtok(auth()->user()->name, ' ') }} — here's your account at a glance.</p>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl p-4 text-sm">{{ session('success') }}</div>
    @endif

    {{-- Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-neutral-200 rounded-2xl p-5">
            <span class="w-10 h-10 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center mb-3">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z"/></svg>
            </span>
            <p class="text-2xl font-extrabold">{{ number_format($stats['total_orders']) }}</p>
            <p class="text-xs text-neutral-500 font-medium mt-0.5">Total Orders</p>
        </div>
        <div class="bg-white border border-neutral-200 rounded-2xl p-5">
            <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-3">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
            <p class="text-2xl font-extrabold">{{ number_format($stats['pending_orders']) }}</p>
            <p class="text-xs text-neutral-500 font-medium mt-0.5">In Progress</p>
        </div>
        <div class="bg-white border border-neutral-200 rounded-2xl p-5">
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-3">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
            <p class="text-2xl font-extrabold">{{ number_format($stats['delivered_orders']) }}</p>
            <p class="text-xs text-neutral-500 font-medium mt-0.5">Delivered</p>
        </div>
        <div class="bg-white border border-neutral-200 rounded-2xl p-5">
            <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-3">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3"/></svg>
            </span>
            <p class="text-2xl font-extrabold">{{ format_price($stats['total_spent']) }}</p>
            <p class="text-xs text-neutral-500 font-medium mt-0.5">Total Spent</p>
        </div>
    </div>

    {{-- Recent orders --}}
    <div class="bg-white border border-neutral-200 rounded-2xl overflow-hidden">
        <div class="flex items-center justify-between px-4 py-3 border-b border-neutral-100">
            <h2 class="font-bold">Recent Orders</h2>
            <a href="{{ route('account.orders') }}" class="text-xs font-bold text-primary-600 hover:underline">View All</a>
        </div>
        @if ($recentOrders->isEmpty())
            <div class="text-center py-12">
                <p class="text-sm font-semibold text-neutral-500 mb-3">You haven't placed any orders yet</p>
                <a href="{{ route('shop.index') }}" class="inline-block brand-gradient text-white px-6 py-2.5 rounded-xl text-sm font-bold hover:opacity-90">Start Shopping</a>
            </div>
        @else
            <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[500px]">
                <thead class="bg-neutral-50 text-left text-neutral-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Order</th>
                        <th class="px-4 py-3 font-medium">Date</th>
                        <th class="px-4 py-3 font-medium">Total</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @foreach ($recentOrders as $order)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $order->order_number }}</td>
                            <td class="px-4 py-3 text-neutral-600">{{ $order->created_at->format('M d, Y') }}</td>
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
        @endif
    </div>

    {{-- Quick links --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('account.orders') }}" class="group flex items-center gap-3 bg-white border border-neutral-200 rounded-2xl p-4 hover:border-primary-600 transition">
            <span class="w-10 h-10 rounded-xl bg-neutral-100 text-neutral-700 flex items-center justify-center shrink-0 group-hover:bg-primary-50 group-hover:text-primary-600 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/></svg>
            </span>
            <span>
                <span class="block text-sm font-bold">All Orders</span>
                <span class="block text-xs text-neutral-500">Track & manage purchases</span>
            </span>
        </a>
        <a href="{{ route('account.profile') }}" class="group flex items-center gap-3 bg-white border border-neutral-200 rounded-2xl p-4 hover:border-primary-600 transition">
            <span class="w-10 h-10 rounded-xl bg-neutral-100 text-neutral-700 flex items-center justify-center shrink-0 group-hover:bg-primary-50 group-hover:text-primary-600 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
            </span>
            <span>
                <span class="block text-sm font-bold">Manage Profile</span>
                <span class="block text-xs text-neutral-500">Info, address & password</span>
            </span>
        </a>
        <a href="{{ route('account.wishlist') }}" class="group flex items-center gap-3 bg-white border border-neutral-200 rounded-2xl p-4 hover:border-primary-600 transition">
            <span class="w-10 h-10 rounded-xl bg-neutral-100 text-neutral-700 flex items-center justify-center shrink-0 group-hover:bg-primary-50 group-hover:text-primary-600 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
            </span>
            <span>
                <span class="block text-sm font-bold">My Wishlist</span>
                <span class="block text-xs text-neutral-500">{{ number_format($stats['wishlist_count']) }} saved item{{ $stats['wishlist_count'] === 1 ? '' : 's' }}</span>
            </span>
        </a>
        <a href="{{ route('shop.index') }}" class="group flex items-center gap-3 bg-white border border-neutral-200 rounded-2xl p-4 hover:border-primary-600 transition">
            <span class="w-10 h-10 rounded-xl bg-neutral-100 text-neutral-700 flex items-center justify-center shrink-0 group-hover:bg-primary-50 group-hover:text-primary-600 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
            </span>
            <span>
                <span class="block text-sm font-bold">Continue Shopping</span>
                <span class="block text-xs text-neutral-500">Explore the full catalog</span>
            </span>
        </a>
    </div>
</div>
@endsection
