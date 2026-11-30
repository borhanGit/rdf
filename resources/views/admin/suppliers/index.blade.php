@extends('layouts.admin')

@section('admin-content')
<div class="space-y-5">
    {{-- Total Payable stat --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="relative bg-white p-6 rounded-2xl shadow-sm border border-slate-100 overflow-hidden group hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="absolute -top-12 -right-12 w-40 h-40 rounded-full bg-red-100/70 dark:bg-red-900/20 blur-2xl transition-colors duration-300 group-hover:bg-red-200/80 dark:group-hover:bg-red-900/30"></div>
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-red-500 via-rose-500 to-pink-500"></div>
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-red-500 to-rose-600 text-white flex items-center justify-center shadow-lg shadow-red-500/30 relative">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            </div>
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mt-4 dark:text-slate-400">Total Payable</p>
            <div class="flex items-end gap-3 mt-1">
                <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white">{{ format_price_whole($totalPayable) }}</h3>
            </div>
            <p class="text-xs text-slate-400 mt-2 dark:text-slate-500">Owed to all suppliers</p>
        </div>
    </div>

    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold tracking-tight dark:text-white">Suppliers</h1>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.suppliers.pdf', request()->query()) }}" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-orange-600 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors dark:bg-orange-900/20 dark:text-orange-400 dark:hover:bg-orange-900/30" title="Download PDF">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                Download
            </a>
            @can('create_suppliers')
                <a href="{{ route('admin.suppliers.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-orange-600 to-orange-500 text-white text-sm font-bold rounded-xl shadow-lg shadow-orange-500/25 hover:shadow-orange-500/40 hover:from-orange-700 hover:to-orange-600 transition-all duration-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                    <span>Add Supplier</span>
                </a>
            @endcan
        </div>
    </div>

    <form method="GET" action="{{ route('admin.suppliers.index') }}" x-data="inlineSearch" data-results="#suppliers-results" class="flex gap-2 bg-white rounded-2xl shadow-sm border border-slate-100 p-5 dark:bg-[#1C2434] dark:border-slate-700/50">
        <input type="text" name="q" data-search value="{{ request('q') }}" placeholder="Search by name or phone..."
            class="flex-1 max-w-md border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:placeholder-slate-500 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
        <button class="bg-orange-500 hover:bg-orange-600 text-white px-4 rounded-xl text-sm font-bold transition-all">Search</button>
    </form>

    {{-- Results region: swapped in-place by inlineSearch --}}
    <div id="suppliers-results" data-inline-results>
        @include('admin.suppliers._results')
    </div>
</div>
@endsection