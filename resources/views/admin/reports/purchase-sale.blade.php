@extends('layouts.admin')

@section('admin-content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.reports.index') }}" class="p-1.5 rounded-lg text-neutral-500 hover:bg-neutral-100 dark:text-slate-400 dark:hover:bg-slate-700 transition-colors" title="Back to Reports">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="text-xl font-bold dark:text-white">Purchase &amp; Sale Report</h1>
                <p class="text-sm text-neutral-500 dark:text-slate-400">Purchase &amp; sale details for the selected date range</p>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('admin.reports.purchase-sale.pdf', request()->query()) }}" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-orange-600 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors dark:bg-orange-900/20 dark:text-orange-400 dark:hover:bg-orange-900/30" title="Download PDF">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                Download
            </a>
            <form method="GET" class="flex items-center gap-2 flex-wrap">
                <select name="age" id="date-preset" class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1 text-sm">
                    <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>All</option>
                    <option value="today" {{ $filter === 'today' ? 'selected' : '' }}>Today</option>
                    <option value="7" {{ $filter === '7' ? 'selected' : '' }}>Last 7 days</option>
                    <option value="month" {{ $filter === 'month' ? 'selected' : '' }}>This month</option>
                    <option value="last_month" {{ $filter === 'last_month' ? 'selected' : '' }}>Last month</option>
                    <option value="year" {{ $filter === 'year' ? 'selected' : '' }}>This year</option>
                    <option value="custom" {{ $filter === 'custom' ? 'selected' : '' }}>Custom range</option>
                </select>
                <div id="custom-date-range" class="flex gap-2 items-center" style="display: {{ $filter === 'custom' ? 'flex' : 'none' }};">
                    <input type="date" name="date_from" value="{{ $from->format('Y-m-d') }}" class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1 text-sm">
                    <span class="text-sm text-neutral-400">to</span>
                    <input type="date" name="date_to" value="{{ $to->format('Y-m-d') }}" class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1 text-sm">
                </div>
                <button class="text-white bg-orange-500 hover:bg-orange-600 px-4 py-2 text-sm font-bold rounded-xl transition-all">Filter</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-5">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-4">Purchases</p>
            <div class="flex items-center justify-between py-2 border-b border-slate-50 dark:border-slate-700/50 last:border-0">
                <span class="text-sm text-neutral-500 dark:text-slate-400">Total Purchase</span>
                <span class="text-base font-bold dark:text-white">{{ format_price($totalPurchase) }}</span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-slate-50 dark:border-slate-700/50 last:border-0">
                <span class="text-sm text-neutral-500 dark:text-slate-400">Purchase Due</span>
                <span class="text-base font-bold {{ $purchaseDue > 0 ? 'text-amber-600 dark:text-amber-400' : 'dark:text-white' }}">{{ format_price($purchaseDue) }}</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-5">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-4">Sales</p>
            <div class="flex items-center justify-between py-2 border-b border-slate-50 dark:border-slate-700/50 last:border-0">
                <span class="text-sm text-neutral-500 dark:text-slate-400">Total Sale</span>
                <span class="text-base font-bold dark:text-white">{{ format_price($totalSale) }}</span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-slate-50 dark:border-slate-700/50 last:border-0">
                <span class="text-sm text-neutral-500 dark:text-slate-400">Sale Due</span>
                <span class="text-base font-bold {{ $saleDue > 0 ? 'text-amber-600 dark:text-amber-400' : 'dark:text-white' }}">{{ format_price($saleDue) }}</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-5">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-4">Overall</p>
            <div class="flex items-center justify-between py-2 border-b border-slate-50 dark:border-slate-700/50 last:border-0">
                <span class="text-sm text-neutral-500 dark:text-slate-400">Sale &minus; Purchase</span>
                <span class="text-base font-bold {{ $saleMinusPurchase >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">{{ format_price($saleMinusPurchase) }}</span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-slate-50 dark:border-slate-700/50 last:border-0">
                <span class="text-sm text-neutral-500 dark:text-slate-400">Net Due</span>
                <span class="text-base font-bold {{ $netDue >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">{{ format_price($netDue) }}</span>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-4 text-sm text-neutral-500 dark:text-slate-400">
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mr-2">Period</span>
        {{ $from->format('d M Y') }} &mdash; {{ $to->format('d M Y') }}
    </div>
</div>
@endsection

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
