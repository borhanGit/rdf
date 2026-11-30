@extends('layouts.admin')

@section('admin-content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.reports.index') }}" class="p-1.5 rounded-lg text-neutral-500 hover:bg-neutral-100 dark:text-slate-400 dark:hover:bg-slate-700 transition-colors" title="Back to Reports">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <h1 class="text-xl font-bold dark:text-white">Seasonal / Lapsed Buyers</h1>
        </div>
    </div>

    <form method="GET" class="grid sm:grid-cols-4 gap-3 items-end">
        <div class="sm:col-span-2">
            <label class="block text-xs text-neutral-500 dark:text-slate-400 mb-1">Product *</label>
            <select name="product_id" required class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1 text-sm">
                <option value="" disabled {{ request('product_id') ? '' : 'selected' }}>Choose a product…</option>
                @foreach ($products as $p)
                    <option value="{{ $p->id }}" {{ (request('product_id') == $p->id) ? 'selected' : '' }}>{{ $p->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-neutral-500 dark:text-slate-400 mb-1">Look-back window (months)</label>
            <select name="window" class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1 text-sm">
                <option value="6" {{ $window == 6 ? 'selected' : '' }}>Last 6 months</option>
                <option value="12" {{ $window == 12 ? 'selected' : '' }}>Last 12 months</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <label class="flex items-center gap-2 text-sm dark:text-white">
                <input type="checkbox" name="exclude_recent" value="1" {{ request('exclude_recent') ? 'checked' : '' }} class="rounded border-neutral-300">
                Exclude buyers who ordered recently
            </label>
            <button class="text-white bg-orange-500 hover:bg-orange-600 px-4 py-2 text-sm font-bold rounded-xl transition-all">Apply</button>
        </div>
    </form>

    @if ($product)
        <p class="text-sm text-neutral-600 dark:text-slate-300">Customers who bought <span class="font-semibold dark:text-white">{{ $product->name }}</span> between {{ $start }} and {{ $end }}.</p>

        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/50 dark:bg-slate-800/50 text-left">
                    <tr><th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Customer</th><th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Phone</th><th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Email</th><th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Last Order</th><th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                        @forelse ($customers as $c)
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                            <td class="px-6 py-4 dark:text-white">{{ $c['name'] }}</td>
                            <td class="px-6 py-4 text-neutral-500 dark:text-slate-400">{{ $c['phone'] ?? '—' }}</td>
                            <td class="px-6 py-4 text-neutral-500 dark:text-slate-400">{{ $c['email'] ?? '—' }}</td>
                            <td class="px-6 py-4 text-neutral-500 dark:text-slate-400">{{ $c['last_order_at'] ? \Illuminate\Support\Carbon::parse($c['last_order_at'])->format('Y-m-d H:i') : '—' }}</td>
                            <td class="px-6 py-4">
                                <button title="Send SMS" class="p-1 rounded text-neutral-400 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:text-emerald-400 dark:hover:bg-emerald-500/10 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-neutral-500 dark:text-slate-400">No lapsed buyers for this product in this window.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if($customers->hasPages())
                <div class="p-4 border-t border-slate-100 dark:border-slate-700/50">{{ $customers->links() }}</div>
            @endif
        </div>
    @else
        <p class="text-neutral-500 dark:text-slate-400">Select a product and window to see lapsed buyers.</p>
    @endif
</div>
@endsection
