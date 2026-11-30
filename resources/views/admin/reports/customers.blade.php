@extends('layouts.admin')

@section('admin-content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.reports.index') }}" class="p-1.5 rounded-lg text-neutral-500 hover:bg-neutral-100 dark:text-slate-400 dark:hover:bg-slate-700 transition-colors" title="Back to Reports">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <h1 class="text-xl font-bold dark:text-white">Top Customers</h1>
        </div>
        <form method="GET" class="flex items-center gap-2">
            <input type="date" name="from" value="{{ request('from', $from) }}" class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1 text-sm">
            <input type="date" name="to" value="{{ request('to', $to) }}" class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1 text-sm">
            <select name="sort" class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1 text-sm">
                <option value="spend" {{ $sort === 'spend' ? 'selected' : '' }}>Highest Spend</option>
                <option value="count" {{ $sort === 'count' ? 'selected' : '' }}>Most Orders</option>
            </select>
            <button class="bg-neutral-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white px-4 py-2 rounded-lg text-sm font-medium">Apply</button>
        </form>
        @if (count($starUserIds))
            <a href="{{ request()->fullUrlWithQuery(['star' => 1]) }}"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium border transition-all
                    {{ request('star') ? 'bg-yellow-500 text-white border-yellow-500' : 'bg-white dark:bg-slate-800 text-yellow-600 border-yellow-300 dark:border-slate-600 hover:bg-yellow-50 dark:hover:bg-slate-700' }}">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                Star Customers ({{ count($starUserIds) }})
            </a>
            @if (request('star'))
                <a href="{{ request()->fullUrlWithQuery(['star' => null]) }}" class="text-xs text-neutral-500 hover:underline">Clear filter</a>
            @endif
        @endif
    </div>

    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50/50 dark:bg-slate-800/50 text-left">
                <tr>
                    <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Customer</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Phone</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Orders</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Spend</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Discount</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                @forelse ($rows as $row)
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                        <td class="px-6 py-4 dark:text-white">
                            <div class="flex items-center gap-2">
                                <span>{{ $row->customer_name }}</span>
                                @if (in_array($row->user_id, $starUserIds))
                                    <span class="inline-flex items-center text-yellow-500" title="Star customer">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 text-neutral-500 dark:text-slate-400">{{ $row->customer_phone ?? '—' }}</td>
                        <td class="px-6 py-4 text-right dark:text-slate-300">{{ $row->order_count }}</td>
                        <td class="px-6 py-4 text-right font-semibold dark:text-white">{{ format_price($row->total_spend) }}</td>
                        <td class="px-6 py-4 text-right dark:text-slate-300">{{ format_price($row->total_discount) }}</td>
                        <td class="px-6 py-4">
                            <button title="Send SMS" class="p-1 rounded text-neutral-400 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:text-emerald-400 dark:hover:bg-emerald-500/10 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-12 text-center text-neutral-500 dark:text-slate-400">No customer orders in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-100 dark:border-slate-700/50">{{ $rows->links() }}</div>
    </div>
</div>
@endsection
