{{-- Purchases results table + pagination. Swapped in by inlineSearch (AJAX); included by index.blade.php for the no-JS path. --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Purchase</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Supplier</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Total</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Paid</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Due</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Status</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                    @forelse ($purchases as $purchase)
                        <tr class="hover:bg-slate-50/50 transition-colors dark:hover:bg-slate-800/30">
                            <td class="px-6 py-4">
                                <span class="text-sm font-bold text-slate-700 dark:text-slate-200">{{ $purchase->purchase_number }}</span>
                                @if ($purchase->type === 'custom')
                                    <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider bg-purple-100 text-purple-700 dark:bg-purple-900/20 dark:text-purple-400">Custom</span>
                                @endif
                                <p class="text-[10px] text-slate-400 mt-0.5">{{ $purchase->purchase_date->format('M d, Y') }}</p>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600 font-medium dark:text-slate-400">{{ $purchase->supplier?->name ?? '—' }}</td>
                            <td class="px-6 py-4 text-right text-sm font-bold text-slate-700 dark:text-slate-200">{{ format_price_whole($purchase->total_amount) }}</td>
                            <td class="px-6 py-4 text-right text-sm text-emerald-600">{{ format_price_whole($purchase->paid_amount) }}</td>
                            <td class="px-6 py-4 text-right text-sm font-bold {{ $purchase->due_amount > 0 ? 'text-red-500' : 'text-slate-400' }}">{{ format_price_whole($purchase->due_amount) }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $purchase->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-400' : ($purchase->payment_status === 'partial' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/20 dark:text-amber-400' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400') }}">
                                    {{ $purchase->payment_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.purchases.show', $purchase) }}" class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-600 hover:bg-orange-500 hover:text-white transition-all dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-orange-500 dark:hover:text-white">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-12 text-center text-slate-400 text-sm">No purchases found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $purchases->links() }}</div>
    </div>

