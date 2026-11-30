@extends('layouts.admin')

@section('admin-content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.reports.index') }}" class="p-1.5 rounded-lg text-neutral-500 hover:bg-neutral-100 dark:text-slate-400 dark:hover:bg-slate-700 transition-colors" title="Back to Reports">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <h1 class="text-xl font-bold dark:text-white">Expense Report</h1>
        </div>
        <a href="{{ route('admin.reports.expense.pdf', request()->query()) }}" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-orange-600 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors dark:bg-orange-900/20 dark:text-orange-400 dark:hover:bg-orange-900/30" title="Download PDF">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
            Download
        </a>
    </div>

    {{-- Summary (recalculated for the current filter) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-5">
            <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ format_price($summary['in']) }}</p>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Total In</p>
        </div>
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-5">
            <p class="text-2xl font-bold text-red-600 dark:text-red-400">{{ format_price($summary['out']) }}</p>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Total Out</p>
        </div>
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-5">
            <p class="text-2xl font-bold {{ $summary['net'] >= 0 ? 'text-orange-600 dark:text-orange-400' : 'text-red-600 dark:text-red-400' }}">{{ format_price($summary['net']) }}</p>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Net</p>
        </div>
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-5">
            <p class="text-2xl font-bold text-slate-700 dark:text-slate-200">{{ $summary['count'] }}</p>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Entries</p>
        </div>
    </div>

    {{-- Filters (money page parity) --}}
    <form method="GET" action="{{ route('admin.reports.expense') }}" class="flex flex-wrap items-center gap-3 bg-white rounded-2xl shadow-sm border border-slate-100 p-5 dark:bg-[#1C2434] dark:border-slate-700/50">
        <select name="type" class="px-3 py-2 text-xs font-semibold rounded-xl border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
            <option value="all">All types</option>
            @foreach ($types as $type => $direction)
                <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>{{ \App\Models\MoneyTransaction::labelFor($type) }}</option>
            @endforeach
        </select>
        <select name="category" class="px-3 py-2 text-xs font-semibold rounded-xl border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
            <option value="">All categories</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from', '') }}" class="px-3 py-2 text-xs rounded-xl border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
        <input type="date" name="to" value="{{ request('to', '') }}" class="px-3 py-2 text-xs rounded-xl border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
        <button class="px-4 py-2 text-xs font-bold text-white bg-orange-500 rounded-xl hover:bg-orange-600">Filter</button>
    </form>

    {{-- Ledger table (money page parity) --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
        <div class="p-6 border-b border-slate-50 dark:border-slate-700/50">
            <h3 class="font-bold text-slate-800 dark:text-white">Ledger</h3>
            <p class="text-xs text-slate-400 mt-1 dark:text-slate-500">Every cash movement, in one place</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Date</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Type</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Description</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                    @forelse ($transactions as $transaction)
                        <tr class="hover:bg-slate-50/50 transition-colors dark:hover:bg-slate-800/30">
                            <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-300">{{ $transaction->transaction_date->format('M d, Y') }}</td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $transaction->direction === 'in' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-400' : 'bg-red-100 text-red-700 dark:bg-red-900/20 dark:text-red-400' }}">
                                    {{ \App\Models\MoneyTransaction::labelFor($transaction->type) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-400">
                                @if ($transaction->reference_type === 'App\Models\Expense' && $transaction->reference)
                                    <span class="font-medium text-slate-700 dark:text-slate-300">{{ $transaction->reference->category }}:</span>
                                    @if ($transaction->reference->staff)
                                        <span class="text-slate-500 dark:text-slate-400"> {{ $transaction->reference->staff->user->name }}</span>
                                    @endif
                                    @if ($transaction->description)
                                        <span class="text-slate-500 dark:text-slate-400"> {{ $transaction->description }}</span>
                                    @endif
                                @else
                                    {{ $transaction->description ?? '—' }}
                                @endif
                                @if ($transaction->reference_type === 'App\Models\Order' && $transaction->reference)
                                    <span class="block text-[10px] text-slate-400">{{ $transaction->reference->order_number }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <span class="text-sm font-bold {{ $transaction->direction === 'in' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500 dark:text-red-400' }}">
                                    {{ $transaction->direction === 'in' ? '+' : '−' }}{{ format_price($transaction->amount) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-12 text-center text-slate-400 text-sm">No transactions found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $transactions->links() }}</div>
    </div>
</div>
@endsection
