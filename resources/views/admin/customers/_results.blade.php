{{-- Customers results table + pagination. Swapped in by inlineSearch (AJAX); included by index.blade.php for the no-JS path. --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Customer</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Email</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Phone</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Orders</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Due</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Joined</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-slate-50/50 transition-colors dark:hover:bg-slate-800/30">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="w-9 h-9 rounded-full bg-neutral-200 dark:bg-slate-700 dark:text-slate-300 flex items-center justify-center text-sm font-semibold uppercase">{{ substr($customer->name, 0, 1) }}</span>
                                    <span class="text-sm font-semibold text-slate-800 dark:text-white">{{ $customer->name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-400">{{ $customer->email }}</td>
                            <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-400">{{ $customer->phone ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-400">{{ $customer->orders_count }}</td>
                            @php($due = (float) $customer->previous_due + (float) ($customer->due_sum ?? 0))
                            <td class="px-6 py-4 text-right">
                                <span class="text-sm font-bold {{ $due > 0 ? 'text-red-500' : 'text-slate-400' }}">{{ format_price_whole($due) }}</span>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">{{ $customer->created_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-600 hover:bg-orange-500 hover:text-white transition-all dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-orange-500 dark:hover:text-white">View</a>
                                @can('edit_customers')
                                <a href="{{ route('admin.customers.edit', $customer) }}" class="ml-2 inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-600 hover:bg-orange-500 hover:text-white transition-all dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-orange-500 dark:hover:text-white">Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-12 text-center text-slate-400 text-sm">No customers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $customers->links() }}</div>
    </div>

