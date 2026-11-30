@extends('layouts.admin')

@section('admin-content')
<div class="max-w-5xl">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-bold dark:text-white">Reports</h1>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <a href="{{ route('admin.reports.profit-loss') }}" class="bg-white rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50 p-5 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                <span class="font-semibold dark:text-white">Profit & Loss</span>
            </div>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Daily, weekly, monthly profit and expense summary.</p>
        </a>

        <a href="{{ route('admin.reports.due') }}" class="bg-white rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50 p-5 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m-3-3H9m12-6V7a4 4 0 00-4-4h-2a4 4 0 00-4 4v3"></path></svg>
                <span class="font-semibold dark:text-white">Due Customers</span>
            </div>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Who owes money and how much.</p>
        </a>

        <a href="{{ route('admin.reports.collections') }}" class="bg-white rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50 p-5 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span class="font-semibold dark:text-white">Online Collections</span>
            </div>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Payment collections from online orders.</p>
        </a>

        <a href="{{ route('admin.reports.products') }}" class="bg-white rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50 p-5 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10a2 2 0 01-2 2H6a2 2 0 01-2-2V7"></path></svg>
                <span class="font-semibold dark:text-white">Product Performance</span>
            </div>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Units sold and revenue by product / variant.</p>
        </a>

        <a href="{{ route('admin.reports.customers') }}" class="bg-white rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50 p-5 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                <span class="font-semibold dark:text-white">Top Customers</span>
            </div>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Highest-value and most frequent buyers.</p>
        </a>

        <a href="{{ route('admin.reports.seasonal') }}" class="bg-white rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50 p-5 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3M4 20h16v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2z"></path></svg>
                <span class="font-semibold dark:text-white">Seasonal / Lapsed</span>
            </div>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Past buyers worth re-engaging.</p>
        </a>

        <a href="{{ route('admin.reports.expense') }}" class="bg-white rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50 p-5 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="12" rx="2"></rect><circle cx="12" cy="12" r="2.5"></circle><path d="M6 12h.01M18 12h.01"></path></svg>
                <span class="font-semibold dark:text-white">Expense Report</span>
            </div>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Cash in, cash out and expenses — filterable.</p>
        </a>

        <a href="{{ route('admin.reports.purchase-sale') }}" class="bg-white rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50 p-5 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.3 2.3c-.6.6-.2 1.7.7 1.7H17m0 4a1 1 0 100-2 1 1 0 000 2zm-8 0a1 1 0 100-2 1 1 0 000 2z"></path></svg>
                <span class="font-semibold dark:text-white">Purchase &amp; Sale Report</span>
            </div>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Purchase, sale and due totals for a date range.</p>
        </a>

        @can('view_closing')
        <a href="{{ route('admin.closing.index') }}" class="bg-white rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50 p-5 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                <span class="font-semibold dark:text-white">Monthly Closing</span>
            </div>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Close a month and lock its figures.</p>
        </a>
        @endcan
    </div>
</div>
@endsection
