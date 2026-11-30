@extends('layouts.admin')

@section('admin-content')
<div class="space-y-8">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.suppliers.index') }}" class="w-9 h-9 flex items-center justify-center rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 hover:text-orange-600 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="text-xl font-bold tracking-tight dark:text-white">{{ $supplier->name }}</h1>
                <p class="text-sm text-slate-400 mt-1">{{ $supplier->phone ?? '—' }} {{ $supplier->address ? '· ' . $supplier->address : '' }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.suppliers.show.pdf', $supplier->id) }}" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-orange-600 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors dark:bg-orange-900/20 dark:text-orange-400 dark:hover:bg-orange-900/30" title="Download PDF">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                Download
            </a>
            @can('edit_suppliers')
            <a href="{{ route('admin.suppliers.edit', $supplier->id) }}" class="px-5 py-2 text-sm font-semibold text-white bg-orange-500 hover:bg-orange-600 rounded-xl transition-all">Edit Supplier</a>
            @endcan
            <div class="bg-red-50 dark:bg-red-900/20 border border-red-100 dark:border-red-800/30 rounded-2xl px-5 py-3 text-center">
                <p class="text-xs font-semibold text-red-500 dark:text-red-400 uppercase tracking-wider">Payable</p>
                <p class="text-xl font-extrabold text-red-600 dark:text-red-400">{{ format_price_whole($payable) }}</p>
                @if ((float) $supplier->previous_payable > 0)
                    <p class="text-[11px] text-red-600/80 dark:text-red-400/80">incl. previous payable {{ format_price_whole($supplier->previous_payable) }}</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Pay Supplier — only shown while there is an outstanding payable --}}
    @if ($payable > 0)
    @can('pay_suppliers')
    <form method="POST" action="{{ route('admin.suppliers.pay', $supplier) }}" class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4 dark:bg-[#1C2434] dark:border-slate-700/50">
        @csrf
        <h3 class="font-bold text-slate-800 dark:text-white">Pay Supplier</h3>
        <div class="grid sm:grid-cols-3 gap-4">
            <input type="number" name="amount" min="1" max="{{ $payable }}" step="1" required placeholder="Amount (max {{ format_price_whole($payable) }})"
                class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
            <input type="date" name="date" value="{{ date('Y-m-d') }}"
                class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
            <input type="text" name="note" placeholder="Note (optional)"
                class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
        </div>
        <button class="px-6 py-2.5 rounded-xl text-sm font-bold text-white bg-orange-500 hover:bg-orange-600 transition-all">Record Payment</button>
        @error('message')
            <p class="text-sm text-red-500">{{ $message }}</p>
        @enderror
    </form>
    @endcan
    @endif

    {{-- Purchase History --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
        <div class="p-6 border-b border-slate-50 dark:border-slate-700/50">
            <h3 class="font-bold text-slate-800 dark:text-white">Purchases</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Number</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Date</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Total</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Paid</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Status</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Payable</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                    @if ((float) $supplier->previous_payable > 0)
                        <tr class="bg-amber-50/50 transition-colors dark:bg-amber-900/10">
                            <td class="px-6 py-4 text-sm font-bold text-amber-700 dark:text-amber-400">Previous Payable</td>
                            <td class="px-6 py-4 text-sm text-slate-400">—</td>
                            <td class="px-6 py-4 text-right text-sm text-slate-400">—</td>
                            <td class="px-6 py-4 text-right text-sm text-slate-400">—</td>
                            <td class="px-6 py-4 text-sm text-slate-400">—</td>
                            <td class="px-6 py-4 text-right text-sm font-bold text-red-500 dark:text-red-400">{{ format_price_whole($supplier->previous_payable) }}</td>
                            <td class="px-6 py-4 text-right text-sm text-slate-400">—</td>
                        </tr>
                    @endif
                    @forelse ($purchases as $purchase)
                        <tr class="hover:bg-slate-50/50 transition-colors dark:hover:bg-slate-800/30">
                            <td class="px-6 py-4 text-sm font-bold text-slate-700 dark:text-slate-200">{{ $purchase->purchase_number }}</td>
                            <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-400">{{ $purchase->purchase_date->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-right text-sm font-bold text-slate-700 dark:text-slate-200">{{ format_price_whole($purchase->total_amount) }}</td>
                            <td class="px-6 py-4 text-right text-sm text-emerald-600">{{ format_price_whole($purchase->paid_amount) }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $purchase->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($purchase->payment_status === 'partial' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600') }} dark:bg-emerald-900/20">
                                    {{ $purchase->payment_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right text-sm font-bold {{ $purchase->due_amount > 0 ? 'text-red-500 dark:text-red-400' : 'text-slate-400' }}">{{ format_price_whole($purchase->due_amount) }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.purchases.show', $purchase) }}" class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-600 hover:bg-orange-500 hover:text-white transition-all dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-orange-500 dark:hover:text-white">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-12 text-center text-slate-400 text-sm">No purchases from this supplier yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection