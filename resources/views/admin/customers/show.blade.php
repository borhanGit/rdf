@extends('layouts.admin')

@section('admin-content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.customers.index') }}" class="w-9 h-9 flex items-center justify-center rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 hover:text-orange-600 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="text-xl font-bold tracking-tight dark:text-white">{{ $customer->name }}</h1>
                <p class="text-sm text-slate-400 mt-1">{{ $customer->email }} · {{ $customer->phone ?? '—' }} · Joined {{ $customer->created_at->format('M d, Y') }}</p>
                @php($lastSms = $customer->smsReminders()->latest('id')->first())
                <p class="mt-1.5 flex flex-wrap items-center gap-2 text-xs">
                    @if($customer->sms_reminders_enabled)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-700">SMS reminders on</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-500">SMS reminders off</span>
                    @endif
                    @if($lastSms)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $lastSms->status === 'sent' ? 'bg-emerald-100 text-emerald-700' : ($lastSms->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">last SMS: {{ $lastSms->status }}</span>
                        <span class="text-slate-400">{{ ($lastSms->sent_at ?? $lastSms->created_at)->diffForHumans() }}</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-500">no SMS yet</span>
                    @endif
                </p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            @can('edit_customers')
            <a href="{{ route('admin.customers.edit', $customer->id) }}" class="px-5 py-2 text-sm font-semibold text-white bg-orange-500 hover:bg-orange-600 rounded-xl transition-all">Edit Customer</a>
            @endcan
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
        <div class="p-6 border-b border-slate-50 dark:border-slate-700/50">
            <h3 class="font-bold text-slate-800 dark:text-white">Order History</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Order</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Total</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Due</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Status</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Payment</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Date</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                    @if ((float) $customer->previous_due > 0)
                        <tr class="bg-amber-50/50 transition dark:bg-amber-900/10">
                            <td class="px-6 py-4">
                                <span class="font-semibold text-amber-700 dark:text-amber-400">Previous Due</span>
                                <div class="mt-0.5 text-xs text-neutral-400">Carried over balance</div>
                            </td>
                            <td class="px-6 py-4 text-right text-neutral-400">—</td>
                            <td class="px-6 py-4 text-right">
                                <span class="text-sm font-bold text-rose-600 dark:text-rose-400">{{ format_price($customer->previous_due) }}</span>
                            </td>
                            <td class="px-6 py-4 text-neutral-400">—</td>
                            <td class="px-6 py-4 text-neutral-400">—</td>
                            <td class="px-6 py-4 text-neutral-400">—</td>
                            <td class="px-6 py-4 text-right text-neutral-400">—</td>
                        </tr>
                    @endif
                    @forelse ($customer->orders as $order)
                        <tr class="hover:bg-slate-50/50 transition-colors dark:hover:bg-slate-800/30">
                            <td class="px-6 py-4">
                                @can('view_orders')
                                <a href="{{ route('admin.orders.show', $order) }}" class="text-sm font-bold text-slate-700 hover:underline dark:text-blue-400">{{ $order->order_number }}</a>
                                @else
                                <span class="text-sm font-bold text-slate-700 dark:text-blue-400">{{ $order->order_number }}</span>
                                @endcan
                            </td>
                            <td class="px-6 py-4 text-right text-sm font-bold text-slate-700 dark:text-slate-200">{{ format_price_whole($order->total) }}</td>
                            <td class="px-6 py-4 text-right">
                                @if ($order->due_amount > 0 && in_array($order->payment_status, ['due', 'partial']))
                                    <span class="text-sm font-bold text-rose-600 dark:text-rose-400">{{ format_price($order->due_amount) }}</span>
                                @else
                                    <span class="text-sm text-slate-400 dark:text-slate-500">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $order->status === 'delivered' ? 'bg-emerald-100 text-emerald-700' : ($order->status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-600') }} dark:bg-slate-800 dark:text-slate-400">{{ $order->status }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ in_array($order->payment_status, ['paid', 'cash']) ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }} dark:bg-emerald-900/20">{{ $order->payment_status }}</span>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">{{ $order->created_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-right">
                                @can('edit_orders')
                                @if ($order->due_amount > 0 && in_array($order->payment_status, ['due', 'partial']))
                                <button
                                    type="button"
                                    onclick="openPaymentModal(
                                        {{ $order->id }},
                                        @js($order->order_number),
                                        {{ (float) $order->due_amount }}
                                    )"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:focus:ring-offset-[#1C2434]"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.21 0-4 1.343-4 3s1.79 3 4 3 4 1.343 4 3-1.79 3-4 3m0-14v2m0 12v2m8-8a8 8 0 11-16 0 8 8 0 0116 0z"/>
                                    </svg>
                                    Pay Due
                                </button>
                                @else
                                <span class="text-sm text-slate-400 dark:text-slate-500">—</span>
                                @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-12 text-center text-slate-400 text-sm">No orders from this customer.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('admin.reports._payment_modal')
</div>
@endsection
