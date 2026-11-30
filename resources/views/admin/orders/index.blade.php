@extends('layouts.admin')

@section('admin-content')
<div class="space-y-6">
    {{-- Order Stats Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Today's Orders -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-md transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="w-14 h-14 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center group-hover:bg-orange-500 group-hover:text-white transition-colors duration-300 dark:bg-orange-900/20 dark:text-orange-400 dark:group-hover:bg-orange-500 dark:group-hover:text-white">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Today's Orders</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-1 dark:text-white">{{ $orderStats['today_orders'] }}</h3>
                <p class="text-xs text-slate-400 font-normal mt-1 dark:text-slate-500">Orders placed today</p>
            </div>
        </div>

        <!-- Pending Orders -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-md transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="w-14 h-14 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:bg-amber-600 group-hover:text-white transition-colors duration-300 dark:bg-amber-900/20 dark:text-amber-400 dark:group-hover:bg-amber-600 dark:group-hover:text-white">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Pending Orders</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-1 dark:text-white">{{ $orderStats['pending_orders'] }}</h3>
                <p class="text-xs text-slate-400 font-normal mt-1 dark:text-slate-500">Awaiting fulfillment</p>
            </div>
        </div>

        <!-- Today's Cash/Paid Orders -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-md transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="w-14 h-14 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:bg-emerald-600 group-hover:text-white transition-colors duration-300 dark:bg-emerald-900/20 dark:text-emerald-400 dark:group-hover:bg-emerald-600 dark:group-hover:text-white">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Today's Cash/Paid Orders</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-1 dark:text-white">{{ $orderStats['today_paid_orders'] }}</h3>
                <p class="text-xs text-slate-400 font-normal mt-1 dark:text-slate-500">Paid or cash orders today</p>
            </div>
        </div>

        <!-- Due/Partial Orders -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-md transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="w-14 h-14 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center group-hover:bg-rose-600 group-hover:text-white transition-colors duration-300 dark:bg-rose-900/20 dark:text-rose-400 dark:group-hover:bg-rose-600 dark:group-hover:text-white">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Due/Partial Orders</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-1 dark:text-white">{{ $orderStats['due_orders'] }}</h3>
                <p class="text-xs text-slate-400 font-normal mt-1 dark:text-slate-500">Orders with outstanding balance</p>
            </div>
        </div>
    </div>

{{-- Card --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
            {{-- Card Header --}}
            <form id="filter_orders" method="GET" action="{{ route('admin.orders.index') }}" x-data="inlineSearch" data-results="#orders-results" class="border-b border-slate-100 dark:border-slate-700/50">
                <div class="flex flex-wrap items-center gap-3 px-6 py-4">
                    <h5 class="text-sm font-bold text-slate-700 dark:text-slate-200">All Orders</h5>

                    {{-- Delivery Status --}}
                    <select name="delivery_status" class="px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white text-slate-600 focus:ring-0 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                        <option value="">All Status</option>
                        @foreach (['pending' => 'Pending', 'confirmed' => 'Confirmed', 'picked_up' => 'Picked Up', 'on_the_way' => 'On the Way', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $value => $label)
                            <option value="{{ $value }}" {{ request('delivery_status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>

                    {{-- Payment Status --}}
                    <select name="payment_status" class="px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white text-slate-600 focus:ring-0 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                        <option value="">All Payment</option>
                        <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="unpaid" {{ request('payment_status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="cash" {{ request('payment_status') === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="due" {{ request('payment_status') === 'due' ? 'selected' : '' }}>Due</option>
                    </select>

                    {{-- Source --}}
                    <select name="source" class="px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white text-slate-600 focus:ring-0 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                        <option value="">All Source</option>
                        <option value="pos" {{ request('source') === 'pos' ? 'selected' : '' }}>Quicksell</option>
                        <option value="online" {{ request('source') === 'online' ? 'selected' : '' }}>Online</option>
                    </select>

                    {{-- Date Range Presets --}}
                    <select name="date_preset" class="px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white text-slate-600 focus:ring-0 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                        <option value="">All Dates</option>
                        <option value="today" {{ request('date_preset') === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="yesterday" {{ request('date_preset') === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                        <option value="last_7_days" {{ request('date_preset') === 'last_7_days' ? 'selected' : '' }}>Last 7 Days</option>
                        <option value="this_month" {{ request('date_preset') === 'this_month' ? 'selected' : '' }}>This Month</option>
                        <option value="custom" {{ request('date_preset') === 'custom' ? 'selected' : '' }}>Date Range</option>
                    </select>

                    {{-- Custom Date Range (shown when 'custom' is selected) --}}
                    <div id="custom-date-range" class="flex gap-2 items-center" style="display: {{ request('date_preset') === 'custom' ? 'flex' : 'none' }};">
                        <input type="date" name="date_from" value="{{ request('date_from') }}" class="px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white text-slate-600 focus:ring-0 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                        <span class="text-sm text-slate-400">to</span>
                        <input type="date" name="date_to" value="{{ request('date_to') }}" class="px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white text-slate-600 focus:ring-0 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                    </div>

                    {{-- Search --}}
                    <div class="relative flex-1 min-w-[200px]">
                        <input type="text" name="search" data-search value="{{ request('search') }}" placeholder="Search as you type..." onkeydown="if(event.key==='Enter')this.form.submit()" class="pl-9 pr-3 py-2 text-sm border border-slate-200 rounded-lg bg-white text-slate-600 placeholder-slate-400 focus:ring-0 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 dark:placeholder-slate-500 w-full">
                        <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>

                    {{-- Filter Button --}}
                    <button type="submit" class="text-white bg-orange-500 hover:bg-orange-600 px-4 py-2 text-sm font-bold rounded-xl transition-all">Filter</button>
                </div>
            </form>

        {{-- Results region: swapped in-place by inlineSearch --}}
        <div id="orders-results" data-inline-results>
            @include('admin.orders._results')
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    // Date preset dropdown - show/hide custom date range
    const datePresetSelect = document.querySelector('select[name="date_preset"]');
    const customDateRange = document.getElementById('custom-date-range');

    if (datePresetSelect && customDateRange) {
        function toggleCustomDateRange() {
            customDateRange.style.display = datePresetSelect.value === 'custom' ? 'flex' : 'none';
        }
        datePresetSelect.addEventListener('change', toggleCustomDateRange);
        toggleCustomDateRange();
    }
</script>
@endpush
