{{-- Suppliers results table + pagination. Swapped in by inlineSearch (AJAX); included by index.blade.php for the no-JS path. --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
        <div class="p-6 border-b border-slate-50 dark:border-slate-700/50">
            <h3 class="font-bold text-slate-800 dark:text-white">Supplier List</h3>
            <p class="text-xs text-slate-400 mt-1 dark:text-slate-500">Tap a supplier to see purchases and pay balances</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Supplier</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Phone</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Purchases</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Payable</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                    @forelse ($suppliers as $supplier)
                        <tr class="hover:bg-slate-50/50 transition-colors dark:hover:bg-slate-800/30">
                            <td class="px-6 py-4">
                                <p class="text-sm font-semibold text-slate-800 dark:text-white">{{ $supplier->name }}</p>
                                @if ($supplier->address)
                                    <p class="text-[11px] text-slate-400 mt-0.5">{{ $supplier->address }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-400">{{ $supplier->phone ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-400">{{ $supplier->purchases_count }}</td>
                            <td class="px-6 py-4 text-right">
                                <span class="text-sm font-bold {{ $supplier->payable > 0 ? 'text-red-500' : 'text-slate-400' }}">{{ format_price_whole($supplier->payable) }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.suppliers.show', $supplier) }}" class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-600 hover:bg-orange-500 hover:text-white transition-all dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-orange-500 dark:hover:text-white">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-slate-400 text-sm">No suppliers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $suppliers->links() }}</div>
    </div>

