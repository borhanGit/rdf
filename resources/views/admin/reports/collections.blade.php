@extends('layouts.admin')

@section('admin-content')
<div class="space-y-5 print-area">
    @if (session('success'))
        <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-400">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif
    @if (session('error'))
        <div class="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-400">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
            <span class="font-medium">{{ session('error') }}</span>
        </div>
    @endif

    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.reports.index') }}" class="p-1.5 rounded-lg text-neutral-500 hover:bg-neutral-100 dark:text-slate-400 dark:hover:bg-slate-700 transition-colors" title="Back to Reports">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <h1 class="text-xl font-bold dark:text-white">Online Collections</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.reports.collections.pdf', request()->query()) }}" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-orange-600 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors dark:bg-orange-900/20 dark:text-orange-400 dark:hover:bg-orange-900/30" title="Download PDF">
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

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-5 hover:shadow-md transition-shadow duration-200">
            <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ format_price($totalCollected) }}</p>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Total Taka</p>
        </div>
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-5 hover:shadow-md transition-shadow duration-200">
            <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $totalOrders }}</p>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Total Orders</p>
        </div>
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-5 hover:shadow-md transition-shadow duration-200">
            <p class="text-2xl font-bold text-amber-600 dark:text-amber-400">{{ format_price($totalDeliveryFees) }}</p>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Delivery Fees</p>
        </div>
        <div class="bg-orange-50/60 dark:bg-orange-500/10 rounded-2xl shadow-sm border border-orange-300 dark:border-orange-500/40 p-5 hover:shadow-md transition-shadow duration-200">
            <p class="text-2xl font-bold text-orange-600 dark:text-orange-400">{{ format_price($totalPending) }}</p>
            <p class="text-sm text-orange-700/80 dark:text-orange-300/80 mt-1">Pending taka · {{ $pendingOrders }} {{ Str::plural('order', $pendingOrders) }}</p>
        </div>
    </div>

    @php
        $pagePendingIds = $paginatedCollections->getCollection()->whereNull('courier_collected_at')->pluck('id')->values()->all();
    @endphp

    @can('edit_orders')
    @if (count($pagePendingIds))
        <form id="collect-all-form" method="POST" action="{{ route('admin.reports.collections.collect') }}">
            @csrf
            @foreach ($pagePendingIds as $pid)
                <input type="hidden" name="order_ids[]" value="{{ $pid }}">
            @endforeach
        </form>
    @endif
    @endcan

    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/50 dark:bg-slate-800/50 text-left">
                        <tr>
                            <th class="px-4 py-4 w-10">
                                @can('edit_orders')
                                <input type="checkbox" title="Select all pending"
                                    @if (count($pagePendingIds))
                                        onchange="if (this.checked) document.getElementById('collect-all-form').submit()"
                                    @else
                                        disabled
                                    @endif
                                    class="h-4 w-4 rounded border-neutral-300 dark:border-slate-600 dark:bg-slate-700 text-orange-500 focus:ring-orange-500 cursor-pointer disabled:cursor-not-allowed disabled:opacity-50">
                                @endcan
                            </th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Order Date</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Order #</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Customer</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Phone</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Delivery Fee</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Amount</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                        @forelse ($paginatedCollections as $row)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                <td class="px-4 py-4">
                                    @can('edit_orders')
                                    @if (empty($row->courier_collected_at))
                                        <form method="POST" action="{{ route('admin.reports.collections.collect') }}">
                                            @csrf
                                            <input type="hidden" name="order_ids[]" value="{{ $row->id }}">
                                            <input type="checkbox" title="Mark as collected" onchange="this.form.submit()"
                                                class="h-4 w-4 rounded border-neutral-300 dark:border-slate-600 dark:bg-slate-700 text-orange-500 focus:ring-orange-500 cursor-pointer">
                                        </form>
                                    @else
                                        <input type="checkbox" checked disabled title="Already collected"
                                            class="h-4 w-4 rounded border-neutral-300 dark:border-slate-600 dark:bg-slate-700 text-orange-500 cursor-not-allowed opacity-70">
                                    @endif
                                    @else
                                        <input type="checkbox" disabled title="Editing requires Edit Orders permission"
                                            class="h-4 w-4 rounded border-neutral-300 dark:border-slate-600 dark:bg-slate-700 text-orange-500 cursor-not-allowed opacity-50">
                                    @endcan
                                </td>
                                <td class="px-6 py-4 dark:text-white">{{ \Carbon\Carbon::parse($row->paid_at)->format('d M Y') }}</td>
                                <td class="px-6 py-4 dark:text-white">#{{ $row->order_number }}</td>
                                <td class="px-6 py-4 dark:text-white">{{ $row->customer_name }}</td>
                                <td class="px-6 py-4 dark:text-white">{{ $row->customer_phone ?: '—' }}</td>
                                <td class="px-6 py-4 text-right text-amber-600 dark:text-amber-400">{{ $row->delivery_fee > 0 ? format_price($row->delivery_fee) : 'Free' }}</td>
                                <td class="px-6 py-4 text-right font-semibold text-emerald-600 dark:text-emerald-400">{{ format_price($row->amount) }}</td>
                                <td class="px-6 py-4">
                                    @if (! empty($row->courier_collected_at))
                                        <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-500/15 dark:text-blue-400">Collected</span>
                                    @else
                                        <span class="inline-flex items-center rounded-md bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">Pending</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-12 text-center text-neutral-500 dark:text-slate-400">No collections for this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($paginatedCollections->hasPages())
                    <div class="p-4 border-t border-slate-100 dark:border-slate-700/50">
                        {{ $paginatedCollections->links() }}
                    </div>
                @endif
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
