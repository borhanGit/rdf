@extends('layouts.admin')

@section('admin-content')
<div class="space-y-5">
    {{-- Total Customers stat --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="relative bg-white p-6 rounded-2xl shadow-sm border border-slate-100 overflow-hidden group hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="absolute -top-12 -right-12 w-40 h-40 rounded-full bg-purple-100/70 dark:bg-purple-900/20 blur-2xl transition-colors duration-300 group-hover:bg-purple-200/80 dark:group-hover:bg-purple-900/30"></div>
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-purple-500 via-violet-500 to-fuchsia-500"></div>
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-purple-500 to-violet-600 text-white flex items-center justify-center shadow-lg shadow-purple-500/30 relative">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            </div>
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mt-4 dark:text-slate-400">Total Customers</p>
            <div class="flex items-end gap-3 mt-1">
                <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white">{{ $totalCustomers }}</h3>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[11px] font-semibold dark:bg-emerald-900/30 dark:text-emerald-400">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 15l7-7 7 7"></path></svg>
                    {{ $newCustomersThisMonth }} this month
                </span>
            </div>
            <p class="text-xs text-slate-400 mt-2 dark:text-slate-500">Registered customers</p>
        </div>
    </div>

    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold dark:text-white">Customers</h1>
        <a href="{{ route('admin.customers.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-orange-600 to-orange-500 text-white text-sm font-bold rounded-xl shadow-lg shadow-orange-500/25 hover:shadow-orange-500/40 hover:from-orange-700 hover:to-orange-600 transition-all duration-200">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
            <span>Add Customer</span>
        </a>
    </div>

    <form method="GET" action="{{ route('admin.customers.index') }}" x-data="inlineSearch" data-results="#customers-results" class="flex gap-2 bg-white rounded-2xl shadow-sm border border-slate-100 p-5 dark:bg-[#1C2434] dark:border-slate-700/50">
        <input type="text" name="q" data-search value="{{ request('q') }}" placeholder="Search by name, email, or phone..."
            class="flex-1 max-w-md border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:placeholder-slate-500 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
        <button class="bg-orange-500 hover:bg-orange-600 text-white px-4 rounded-xl text-sm font-bold transition-all">Search</button>
    </form>

    {{-- Results region: swapped in-place by inlineSearch --}}
    <div id="customers-results" data-inline-results>
        @include('admin.customers._results')
    </div>
</div>
@endsection
