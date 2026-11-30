@extends('layouts.admin')

@section('admin-content')
<div class="space-y-8">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight dark:text-white">Money / Cash</h1>
            <p class="text-sm text-slate-400 mt-1">Your cashbox: everything that came in minus everything that went out.</p>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50">
            <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Available Cash</p>
            <h3 class="text-3xl font-extrabold text-slate-800 mt-2 dark:text-white">{{ format_price($availableCash) }}</h3>
            <p class="text-xs text-slate-400 mt-1">Opening cash included</p>
        </div>
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50">
            <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Today's Cash In</p>
            <h3 class="text-3xl font-extrabold text-emerald-600 mt-2 dark:text-emerald-400">{{ format_price($todayIn) }}</h3>
            <p class="text-xs text-slate-400 mt-1">Sales + collections today</p>
        </div>
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50">
            <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Today's Cash Out</p>
            <h3 class="text-3xl font-extrabold text-red-500 mt-2 dark:text-red-400">{{ format_price($todayOut) }}</h3>
            <p class="text-xs text-slate-400 mt-1">Purchases + expenses + withdrawals</p>
        </div>
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50">
            <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Starting Cash Today</p>
            <h3 class="text-3xl font-extrabold text-slate-800 mt-2 dark:text-white">{{ format_price($startingCash) }}</h3>
            <p class="text-xs text-slate-400 mt-1">Balance before today began</p>
        </div>
    </div>

    {{-- Action Forms --}}
    @canany(['add_expense', 'add_money', 'withdraw_money'])
    <div class="flex flex-col lg:flex-row gap-6 items-stretch">
        @can('add_expense')
        <form method="POST" action="{{ route('admin.money.expense') }}" class="flex-1 bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4 dark:bg-[#1C2434] dark:border-slate-700/50">
            @csrf
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-900/20 flex items-center justify-center">
                    <svg class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 00-2 2v4a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2H4zm2 4a1 1 0 011-1h3a1 1 0 110 2H7a1 1 0 01-1-1zm7 0a1 1 0 100 2h1a1 1 0 100-2h-1z" clip-rule="evenodd"></path></svg>
                </div>
                <h3 class="font-bold text-slate-800 dark:text-white">Record Expense</h3>
            </div>

            <div x-data="expenseCategoryPicker(@js($categories))">
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-sm font-medium dark:text-slate-300">Category</label>
                    <button type="button" x-show="!adding" @click="adding = true; newCategory = ''; $nextTick(() => $refs.newCatInput.focus())" class="text-xs font-semibold text-amber-600 hover:text-amber-700 dark:text-amber-400 dark:hover:text-amber-300">+ Add New</button>
                </div>

                <div x-show="adding" x-transition class="flex items-center gap-2 mb-2">
                    <input type="text" x-ref="newCatInput" x-model="newCategory" placeholder="New category name..."
                        @keydown.enter.prevent="addCategory()"
                        @keydown.escape="adding = false"
                        class="flex-1 border border-amber-300 dark:border-amber-600 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400/50 focus:border-amber-400 transition">
                    <button type="button" @click="addCategory()" class="px-3 py-2 text-xs font-bold text-white bg-amber-500 rounded-xl hover:bg-amber-600 transition">Save</button>
                    <button type="button" @click="adding = false" class="px-3 py-2 text-xs font-semibold text-slate-500 bg-slate-100 dark:bg-slate-700 dark:text-slate-400 rounded-xl hover:bg-slate-200 dark:hover:bg-slate-600 transition">Cancel</button>
                </div>
                <div class="relative" @click.outside="open = false">
                    <input type="text"
                        x-model="query"
                        placeholder="Search or type a new category..."
                        @focus="open = true; highlight = 0"
                        @click="open = true; highlight = 0"
                        @input="open = true; highlight = 0; selected = null; $refs.staffSelect && ($refs.staffSelect.value = '')"
                        @keydown.arrow-down.prevent="move(1)"
                        @keydown.arrow-up.prevent="move(-1)"
                        @keydown.enter.prevent="choose()"
                        @keydown.escape="open = false"
                        class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 pr-9 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400/50 focus:border-amber-400 transition">
                    <button type="button" x-show="query.trim().length > 0" @click="reset()" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                    <svg x-show="query.trim().length === 0" class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>

                    <div x-show="open" x-transition.opacity.duration.100ms
                        class="absolute z-30 mt-2 w-full max-h-60 overflow-auto rounded-xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5 py-1.5 dark:bg-slate-800 dark:border-slate-700 dark:shadow-black/30">
                        <template x-for="(opt, i) in matches" :key="opt">
                            <button type="button" @click="select(opt)"
                                :class="highlight === i ? 'bg-amber-50 dark:bg-amber-900/20' : ''"
                                class="w-full flex items-center gap-2.5 px-3.5 py-2 text-left text-sm text-slate-600 dark:text-slate-300 hover:bg-amber-50 dark:hover:bg-amber-900/20 transition-colors">
                                <svg class="w-4 h-4 shrink-0" :class="selected === opt ? 'text-amber-500' : 'text-transparent'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                <span x-text="opt"></span>
                            </button>
                        </template>

                        <p x-show="!matches.length" class="px-3.5 py-2 text-sm text-slate-400">No matching categories.</p>
                    </div>
                </div>
                <input type="hidden" name="category" :value="selected || query">
                <p x-show="!adding" class="text-xs text-slate-400 mt-1 dark:text-slate-500">Search an existing category, or click "+ Add New" to create one.</p>

                <div x-show="(selected || query) === 'Staff Salary' || (selected || query) === 'Salary/Wages'" x-transition class="mt-3">
                    <label class="block text-sm font-medium mb-1 dark:text-slate-300">Staff Member</label>
                    <select name="staff_id" x-ref="staffSelect"
                        @change="const opt = $el.options[$el.selectedIndex]; const salary = opt.dataset.salary || 0; if (salary > 0) $el.closest('form').querySelector('[name=amount]').value = parseFloat(salary).toFixed(2)"
                        class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400/50 focus:border-amber-400 transition">
                        <option value="">Select staff member</option>
                        @foreach ($staffList as $staff)
                            <option value="{{ $staff->id }}" data-salary="{{ $staff->salary_amount ?? 0 }}">{{ $staff->user->name }}{{ $staff->salary_amount ? ' (' . format_price($staff->salary_amount) . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1 dark:text-slate-300">Description</label>
                <input type="text" name="description" placeholder="e.g. shop rent for August"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium mb-1 dark:text-slate-300">Amount</label>
                    <input type="number" name="amount" min="1" step="1" required placeholder="0.00"
                        class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1 dark:text-slate-300">Date</label>
                    <input type="date" name="expense_date" value="{{ date('Y-m-d') }}"
                        class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
                </div>
            </div>
            <button class="w-full py-2.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 transition-all">Record Expense</button>
        </form>
        @endcan

        @can('add_money')
        <form method="POST" action="{{ route('admin.money.owner-add') }}" class="flex-1 bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4 dark:bg-[#1C2434] dark:border-slate-700/50">
            @csrf
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-11.25a.75.75 0 00-1.5 0v2.5h-2.5a.75.75 0 000 1.5h2.5v2.5a.75.75 0 001.5 0v-2.5h2.5a.75.75 0 000-1.5h-2.5v-2.5z" clip-rule="evenodd"></path></svg>
                </div>
                <h3 class="font-bold text-slate-800 dark:text-white">Owner Added Money</h3>
            </div>
            <input type="text" name="description" placeholder="e.g. personal funds invested" class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
            <div class="grid grid-cols-2 gap-3">
                <input type="number" name="amount" min="1" step="1" required placeholder="Amount"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
                <input type="date" name="date" value="{{ date('Y-m-d') }}"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
            </div>
            <button class="w-full py-2.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-emerald-500 to-emerald-600 hover:from-emerald-600 hover:to-emerald-700 transition-all">Add Money</button>
        </form>
        @endcan

        @can('withdraw_money')
        <form method="POST" action="{{ route('admin.money.owner-withdraw') }}" class="flex-1 bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4 dark:bg-[#1C2434] dark:border-slate-700/50">
            @csrf
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-red-50 dark:bg-red-900/20 flex items-center justify-center">
                    <svg class="w-4 h-4 text-red-600 dark:text-red-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM6.5 9.25a.75.75 0 001.5 0v-1.5a.75.75 0 00-1.5 0v1.5zm2.25 2.5a.75.75 0 000 1.5h1.25v1.25a.75.75 0 001.5 0V13.25h1.25a.75.75 0 000-1.5H11V9.25a.75.75 0 00-1.5 0v2.5H8.75z" clip-rule="evenodd"></path></svg>
                </div>
                <h3 class="font-bold text-slate-800 dark:text-white">Owner Withdrawal</h3>
            </div>
            <input type="text" name="description" placeholder="e.g. personal use" class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
            <div class="grid grid-cols-2 gap-3">
                <input type="number" name="amount" min="1" step="1" required placeholder="Amount"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
                <input type="date" name="date" value="{{ date('Y-m-d') }}"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
            </div>
            <button class="w-full py-2.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 transition-all">Withdraw</button>
        </form>
        @endcan
    </div>
    @endcanany

    {{-- Ledger Filters --}}
    <form id="ledger" method="GET" class="flex flex-wrap items-center gap-3 bg-white rounded-2xl shadow-sm border border-slate-100 p-5 dark:bg-[#1C2434] dark:border-slate-700/50" x-init="if (window.location.search) setTimeout(() => $el.scrollIntoView({ block: 'start' }), 100)">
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

    {{-- Ledger Table --}}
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
                                @if ($transaction->reference_type === 'App\\Models\\Expense' && $transaction->reference)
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
                                @if ($transaction->reference_type === 'App\\Models\\Order' && $transaction->reference)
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
