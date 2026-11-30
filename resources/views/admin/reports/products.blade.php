@extends('layouts.admin')

@section('admin-content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.reports.index') }}" class="p-1.5 rounded-lg text-neutral-500 hover:bg-neutral-100 dark:text-slate-400 dark:hover:bg-slate-700 transition-colors" title="Back to Reports">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <h1 class="text-xl font-bold dark:text-white">Product Performance</h1>
        </div>
        <form method="GET" class="flex items-end gap-2">
            <div>
                <label class="block text-xs text-neutral-500 dark:text-slate-400 mb-1">From</label>
                <input type="date" name="from" value="{{ request('from', $from) }}" class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1 text-sm">
            </div>
            <div>
                <label class="block text-xs text-neutral-500 dark:text-slate-400 mb-1">To</label>
                <input type="date" name="to" value="{{ request('to', $to) }}" class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1 text-sm">
            </div>
            <button class="bg-neutral-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white px-4 py-2 rounded-lg text-sm font-medium">Apply</button>
        </form>
    </div>

    @forelse ($rows as $product)
        @php
            $isVariantProduct = $product['variants']->contains(fn ($v) => !empty($v->variant));
            $totalVariants = $product['variants']->count();
        @endphp
        
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-semibold dark:text-white">{{ $product['name'] }}</h2>
                <span class="text-sm text-neutral-500 dark:text-slate-400">{{ $product['sku'] ?? '—' }}</span>
            </div>
            
            @if ($isVariantProduct)
                {{-- Variant Product --}}
                <div class="grid sm:grid-cols-3 gap-4 text-center mb-3">
                    <div>
                        <p class="text-2xl font-bold text-neutral-900 dark:text-white">{{ format_quantity($product['total_qty']) }}</p>
                        <p class="text-xs text-neutral-500 dark:text-slate-400">Units Sold</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-neutral-900 dark:text-white">{{ format_price($product['total_revenue']) }}</p>
                        <p class="text-xs text-neutral-500 dark:text-slate-400">Revenue</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-neutral-900 dark:text-white">{{ $totalVariants }}</p>
                        <p class="text-xs text-neutral-500 dark:text-slate-400">Variants</p>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-sm min-w-[480px]">
                        <thead class="bg-slate-50/50 dark:bg-slate-800/50 text-left">
                            <tr>
                                <th class="px-3 py-2">Variant</th>
                                <th class="px-3 py-2 text-right">Qty</th>
                                <th class="px-3 py-2 text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                            @foreach ($product['variants'] as $v)
                                <tr>
                                    <td class="px-3 py-2 dark:text-slate-300">{{ $v->variant ?: '—' }}</td>
                                    <td class="px-3 py-2 text-right dark:text-slate-300">{{ format_quantity($v->total_qty, $v->unit ?? null) }}</td>
                                    <td class="px-3 py-2 text-right font-semibold dark:text-white">{{ format_price($v->total_revenue) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                {{-- Simple Product --}}
                <div class="grid sm:grid-cols-2 gap-4 text-center">
                    <div>
                        <p class="text-2xl font-bold text-neutral-900 dark:text-white">{{ format_quantity($product['total_qty'], $product['variants']->first()->unit ?? null) }}</p>
                        <p class="text-xs text-neutral-500 dark:text-slate-400">Units Sold</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-neutral-900 dark:text-white">{{ format_price($product['total_revenue']) }}</p>
                        <p class="text-xs text-neutral-500 dark:text-slate-400">Revenue</p>
                    </div>
                </div>
            @endif
        </div>
    @empty
        <p class="text-neutral-500 dark:text-slate-400">No sales data for this period.</p>
    @endforelse

    <div>{{ $rows->links() }}</div>
</div>
@endsection
