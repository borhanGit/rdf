@extends('layouts.admin')

@section('admin-content')
<div class="space-y-8">
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.reports.index') }}" class="p-1.5 rounded-lg text-neutral-500 hover:bg-neutral-100 dark:text-slate-400 dark:hover:bg-slate-700 transition-colors" title="Back to Reports">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <div>
            <h1 class="text-xl font-bold tracking-tight dark:text-white">Monthly Closing</h1>
            <p class="text-sm text-slate-400 mt-1">Close a finished month to lock its sales, expenses and purchases permanently.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 px-4 py-3 rounded-xl text-sm font-medium">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 px-4 py-3 rounded-xl text-sm font-medium">{{ session('error') }}</div>
    @endif

    {{-- ═══ Running Month ═══ --}}
    @if ($runningMonth)
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="flex items-center gap-2 mb-4">
                <h3 class="font-bold text-slate-800 dark:text-white">{{ $runningMonth['start']->format('F Y') }}</h3>
                <span class="text-xs font-medium text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 px-2 py-0.5 rounded-full">Running</span>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Sales</p>
                    <p class="text-lg font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($runningMonth['total_sales']) }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Gross Profit</p>
                    <p class="text-lg font-bold mt-1 {{ $runningMonth['gross_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500' }}">{{ format_price($runningMonth['gross_profit']) }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Expenses</p>
                    <p class="text-lg font-bold text-red-500 mt-1">{{ format_price($runningMonth['total_expenses']) }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Net Profit</p>
                    <p class="text-lg font-bold mt-1 {{ $runningMonth['net_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500' }}">{{ format_price($runningMonth['net_profit']) }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Available Stock</p>
                    <p class="text-lg font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($runningMonth['estimated_stock']) }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Customer Due</p>
                    <p class="text-lg font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($runningMonth['customer_due']) }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Supplier Payable</p>
                    <p class="text-lg font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($runningMonth['supplier_payable']) }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Available Cash</p>
                    <p class="text-lg font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($runningMonth['available_cash']) }}</p>
                </div>
            </div>

            <p class="text-xs text-slate-400 mt-4 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                This month is still in progress. You can close it after {{ $runningMonth['start']->endOfMonth()->format('M d, Y') }}.
            </p>
        </div>
    @endif

    {{-- ═══ Next Finished Month to Close ═══ --}}
    @if ($nextMonth && $liveData)
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="flex items-center gap-2 mb-4">
                <h3 class="font-bold text-slate-800 dark:text-white">{{ $nextMonth['start']->format('F Y') }}</h3>
                <span class="text-xs font-medium text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20 px-2 py-0.5 rounded-full">Ready to close</span>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Sales</p>
                    <p class="text-lg font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($liveData['total_sales']) }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Gross Profit</p>
                    <p class="text-lg font-bold mt-1 {{ $liveData['gross_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500' }}">{{ format_price($liveData['gross_profit']) }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Expenses</p>
                    <p class="text-lg font-bold text-red-500 mt-1">{{ format_price($liveData['total_expenses']) }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Net Profit</p>
                    <p class="text-lg font-bold mt-1 {{ $liveData['net_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500' }}">{{ format_price($liveData['net_profit']) }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Available Stock</p>
                    <p class="text-lg font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($liveData['estimated_stock']) }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Customer Due</p>
                    <p class="text-lg font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($liveData['customer_due']) }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Supplier Payable</p>
                    <p class="text-lg font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($liveData['supplier_payable']) }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-4">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Available Cash</p>
                    <p class="text-lg font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($liveData['available_cash']) }}</p>
                </div>
            </div>

            @can('close_closing')
            <form method="POST" action="{{ route('admin.closing.close') }}" class="border-t border-slate-100 dark:border-slate-700/50 pt-5">
                @csrf
                <input type="hidden" name="period_start" value="{{ $nextMonth['start']->format('Y-m-d') }}">
                <input type="hidden" name="period_end" value="{{ $nextMonth['end']->format('Y-m-d') }}">

                <div class="flex flex-wrap items-end gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Closing Stock Value (physical count)</label>
                        <input type="number" name="closing_stock_value" value="{{ $liveData['estimated_stock'] }}" min="0" step="1" required
                            class="w-44 border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
                    </div>
                    <button class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition-all">Close Month</button>
                </div>
                <p class="text-xs text-slate-400 mt-2">This will permanently lock all sales, purchases and expenses for {{ $nextMonth['start']->format('F Y') }}.</p>
            </form>
            @endcan
        </div>
    @endif

    {{-- ═══ Closed Months ═══ --}}
    @if ($closings->count())
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 dark:bg-[#1C2434] dark:border-slate-700/50">
            <h3 class="font-bold text-slate-800 dark:text-white mb-4">Closed Months</h3>
            <div class="space-y-4">
                @foreach ($closings as $closing)
                    <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl px-4 py-3">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            </span>
                            <span class="text-sm font-bold text-slate-800 dark:text-white">{{ $closing->period_start->format('F Y') }}</span>
                            <span class="text-xs text-slate-400">Closed {{ $closing->closed_at->format('M d, Y') }}</span>
                        </div>

                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-3">
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Sales</p>
                                <p class="text-sm font-bold text-slate-800 dark:text-white">{{ format_price($closing->total_sales) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Gross Profit</p>
                                <p class="text-sm font-bold {{ (float) $closing->gross_profit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500' }}">{{ format_price($closing->gross_profit) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Expenses</p>
                                <p class="text-sm font-bold text-slate-800 dark:text-white">{{ format_price($closing->total_expenses) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Net Profit</p>
                                <p class="text-sm font-bold {{ (float) $closing->estimated_profit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500' }}">{{ format_price($closing->estimated_profit) }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Closing Stock</p>
                                <p class="text-sm font-bold text-slate-800 dark:text-white">{{ format_price($closing->closing_stock_value) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Customer Due</p>
                                <p class="text-sm font-bold text-slate-800 dark:text-white">{{ format_price($closing->customer_due) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Supplier Payable</p>
                                <p class="text-sm font-bold text-slate-800 dark:text-white">{{ format_price($closing->supplier_payable) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Closing Cash</p>
                                <p class="text-sm font-bold text-slate-800 dark:text-white">{{ format_price($closing->closing_cash) }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $closings->links() }}</div>
        </div>
    @endif

    @if (!$nextMonth && !$runningMonth && !$closings->count())
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-12 text-center dark:bg-[#1C2434] dark:border-slate-700/50">
            <svg class="w-12 h-12 text-emerald-400 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">No months to close yet.</p>
        </div>
    @endif
</div>
@endsection
