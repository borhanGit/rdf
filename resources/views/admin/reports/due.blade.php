@extends('layouts.admin')

@section('admin-content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.reports.index') }}" class="p-1.5 rounded-lg text-neutral-500 hover:bg-neutral-100 dark:text-slate-400 dark:hover:bg-slate-700 transition-colors" title="Back to Reports">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <h1 class="text-xl font-bold dark:text-white">Due Customers</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.reports.due.pdf', request()->query()) }}" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-orange-600 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors dark:bg-orange-900/20 dark:text-orange-400 dark:hover:bg-orange-900/30" title="Download PDF">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                Download
            </a>
            <form method="GET" class="flex items-center gap-2 flex-wrap">
                <select name="age" id="date-preset" class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1 text-sm">
                    <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>All</option>
                    <option value="today" {{ $filter === 'today' ? 'selected' : '' }}>Today</option>
                    <option value="7" {{ $filter === '7' ? 'selected' : '' }}>Last 7 days</option>
                    <option value="month" {{ $filter === 'month' ? 'selected' : '' }}>This month</option>
                    <option value="year" {{ $filter === 'year' ? 'selected' : '' }}>This year</option>
                    <option value="custom" {{ $filter === 'custom' ? 'selected' : '' }}>Custom range</option>
                </select>
                <div id="custom-date-range" class="flex gap-2 items-center" style="display: {{ $filter === 'custom' ? 'flex' : 'none' }};">
                    <input type="date" name="date_from" value="{{ $from->format('Y-m-d') }}" class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1 text-sm">
                    <span class="text-sm text-neutral-400">to</span>
                    <input type="date" name="date_to" value="{{ $to->format('Y-m-d') }}" class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1 text-sm">
                </div>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or phone..."
                    class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:placeholder-slate-500 rounded-lg px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                <button class="text-white bg-orange-500 hover:bg-orange-600 px-4 py-2 text-sm font-bold rounded-xl transition-all">Filter</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-5">
            <p class="text-2xl font-bold text-rose-600 dark:text-rose-400">{{ $summary['customers'] }}</p>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Customers with Due</p>
        </div>
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-5 sm:col-span-2">
            <p class="text-2xl font-bold text-rose-600 dark:text-rose-400">{{ format_price($summary['total_due']) }}</p>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Total Outstanding</p>
        </div>
    </div>

    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50/50 dark:bg-slate-800/50 text-left">
                <tr>
                    <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Customer</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Phone</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Orders</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Total Due</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Oldest Due</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                @forelse ($rows as $row)
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                        <td class="px-6 py-4 dark:text-white">{{ $row['customer'] }}</td>
                        <td class="px-6 py-4 text-neutral-500 dark:text-slate-400">{{ $row['phone'] ?? '—' }}</td>
                        <td class="px-6 py-4 text-neutral-500 dark:text-slate-400">{{ $row['orders']->count() }}</td>
                        <td class="px-6 py-4 text-right font-semibold text-rose-600 dark:text-rose-400">{{ format_price($row['total_due']) }}</td>
                        <td class="px-6 py-4 text-neutral-500 dark:text-slate-400">{{ \Illuminate\Support\Carbon::parse($row['oldest_due_date'])->format('Y-m-d') }}</td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                @if ($row['id'])
                                    <a href="{{ route('admin.reports.due-orders', $row['id']) }}" class="text-xs font-medium text-orange-600 dark:text-orange-400 hover:underline">View order</a>
                                @else
                                    <span class="text-xs text-neutral-400">Walk-in</span>
                                @endif
                                <button title="Send SMS" class="p-1 rounded text-neutral-400 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:text-emerald-400 dark:hover:bg-emerald-500/10 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-12 text-center text-neutral-500 dark:text-slate-400">No due customers.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-100 dark:border-slate-700/50">{{ $rows->links() }}</div>
    </div>
</div>
@push('scripts')
<script>
    const datePreset = document.getElementById('date-preset');
    const customRange = document.getElementById('custom-date-range');
    if (datePreset && customRange) {
        datePreset.addEventListener('change', () => {
            customRange.style.display = datePreset.value === 'custom' ? 'flex' : 'none';
        });
    }
</script>
@endpush
@endsection
