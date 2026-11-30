@extends('layouts.admin')

@section('admin-content')
<div class="space-y-8">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.purchases.index') }}" class="w-9 h-9 flex items-center justify-center rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 hover:text-orange-600 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="text-xl font-bold tracking-tight dark:text-white">{{ $purchase->purchase_number }}
                    @if ($purchase->type === 'custom')
                        <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-purple-100 text-purple-700 dark:bg-purple-900/20 dark:text-purple-400">Custom</span>
                    @endif
                </h1>
                <p class="text-sm text-slate-400 mt-1">
                    {{ $purchase->purchase_date->format('M d, Y') }}
                    @if ($purchase->supplier)
                        · Supplier: <a href="{{ route('admin.suppliers.show', $purchase->supplier) }}" class="text-orange-600 hover:underline">{{ $purchase->supplier->name }}</a>
                    @else
                        · Cash purchase
                    @endif
                </p>
            </div>
        </div>
        <span class="px-3 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider {{ $purchase->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($purchase->payment_status === 'partial' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600') }} dark:bg-emerald-900/20">
            {{ $purchase->payment_status }}
        </span>
    </div>

    {{-- Summary + Pay --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-3 dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="flex justify-between text-sm"><span class="text-slate-500">Total</span><span class="font-bold dark:text-white">{{ format_price_whole($purchase->total_amount) }}</span></div>
            <div class="flex justify-between text-sm"><span class="text-slate-500">Paid</span><span class="font-bold text-emerald-600">{{ format_price_whole($purchase->paid_amount) }}</span></div>
            <div class="flex justify-between text-sm"><span class="text-slate-500">Due</span><span class="font-bold {{ $purchase->due_amount > 0 ? 'text-red-500' : 'text-slate-400' }}">{{ format_price_whole($purchase->due_amount) }}</span></div>
            @if ($purchase->note)
                <div class="pt-2 border-t border-slate-100 dark:border-slate-700/50 text-sm text-slate-500 dark:text-slate-400">Note: {{ $purchase->note }}</div>
            @endif

            @if ($purchase->hasDue())
                @can('pay_purchases')
                <form method="POST" action="{{ route('admin.purchases.pay', $purchase) }}" class="pt-4 border-t border-slate-100 dark:border-slate-700/50 space-y-3">
                    @csrf
                    <h4 class="font-bold text-slate-800 dark:text-white text-sm">Pay Supplier</h4>
                    <div class="flex gap-2">
                        <input type="number" name="amount" min="1" max="{{ (float) $purchase->due_amount }}" step="1" required placeholder="Amount"
                            class="flex-1 border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
                        <button class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-orange-500 hover:bg-orange-600">Pay</button>
                    </div>
                    <input type="date" name="date" value="{{ date('Y-m-d') }}" class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
                </form>
                @endcan
            @endif
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="p-6 border-b border-slate-50 dark:border-slate-700/50">
                <h3 class="font-bold text-slate-800 dark:text-white">Items</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Product</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Variant</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Qty</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Unit Cost</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                        @foreach ($purchase->items as $item)
                            <tr>
                                <td class="px-6 py-4 text-sm font-medium text-slate-700 dark:text-slate-200">{{ $item->product_name }}</td>
                                <td class="px-6 py-4 text-sm text-slate-500">{{ $item->variant ?? '—' }}</td>
                                <td class="px-6 py-4 text-right text-sm text-slate-600 dark:text-slate-400">
                                    {{ trim(format_quantity($item->quantity).' '.($item->unit ?? '')) }}
                                </td>
                                <td class="px-6 py-4 text-right text-sm text-slate-600 dark:text-slate-400">{{ format_price_whole($item->unit_cost) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-bold text-slate-700 dark:text-slate-200">{{ format_price_whole($item->line_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
