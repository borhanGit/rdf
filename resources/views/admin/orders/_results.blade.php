{{-- Orders results table + pagination. Swapped in by inlineSearch (AJAX); included by index.blade.php for the no-JS path. --}}
        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Order</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Num. of Products</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Customer</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Amount</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Status</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Payment Method</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Payment Status</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Date</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Options</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-slate-50/50 transition-colors group dark:hover:bg-slate-800/30">

                            {{-- Order Number --}}
                            <td class="px-6 py-4">
                                @can('view_orders')
                                <a href="{{ route('admin.orders.show', $order) }}" class="text-sm font-bold text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300">
                                    {{ $order->order_number }}
                                </a>
                                @else
                                <span class="text-sm font-bold text-slate-600 dark:text-slate-300">{{ $order->order_number }}</span>
                                @endcan
                                @if (empty($order->viewed_at))
                                    <span class="inline-block ml-1 px-1.5 py-0.5 text-[9px] font-bold rounded bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">New</span>
                                @endif
                            </td>

                            {{-- Num of Products --}}
                            <td class="px-6 py-4">
                                <span class="text-sm text-slate-600 dark:text-slate-300">{{ $order->items_count }}</span>
                            </td>

                            {{-- Customer --}}
                            <td class="px-6 py-4">
                                <div>
                                    <p class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ $order->customer_name }}</p>
                                    @if ($order->customer_phone)
                                        <p class="text-[12px] text-slate-500 dark:text-slate-400">{{ $order->customer_phone }}</p>
                                    @endif
                                    @if ($order->customer_email)
                                        <p class="text-[12px] text-slate-500 dark:text-slate-400">{{ $order->customer_email }}</p>
                                    @endif
                                </div>
                            </td>

                            {{-- Amount --}}
                            <td class="px-6 py-4">
                                <span class="text-sm font-bold text-slate-700 dark:text-slate-200">{{ format_price($order->total) }}</span>
                            </td>

                            {{-- Status --}}
                            <td class="px-6 py-4">
                                @php
                                    $statusColors = [
                                        'pending'    => 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
                                        'placed'     => 'bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400',
                                        'confirmed'  => 'bg-amber-100 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400',
                                        'processed'  => 'bg-indigo-100 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400',
                                        'shipped'    => 'bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400',
                                        'delivered'  => 'bg-emerald-100 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400',
                                        'cancelled'  => 'bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400',
                                    ];
                                @endphp
                                <span class="inline-block px-2.5 py-1 text-[11px] font-bold rounded-full {{ $statusColors[$order->status] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ ucfirst($order->status) }}
                                </span>
                            </td>

                            {{-- Payment Method --}}
                            <td class="px-6 py-4">
                                <span class="text-sm capitalize text-slate-600 dark:text-slate-300">{{ $order->payment_method }}</span>
                            </td>

                            {{-- Payment Status --}}
                            <td class="px-6 py-4">
                                @if (in_array($order->payment_status, ['paid', 'cash']))
                                    <span class="inline-block px-2.5 py-1 text-[11px] font-bold rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">{{ ucfirst($order->payment_status) }}</span>
                                @elseif ($order->payment_status === 'partial')
                                    <span class="inline-block px-2.5 py-1 text-[11px] font-bold rounded-full bg-amber-100 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400">Partial</span>
                                @elseif ($order->payment_status === 'due')
                                    <span class="inline-block px-2.5 py-1 text-[11px] font-bold rounded-full bg-orange-100 text-orange-600 dark:bg-orange-900/30 dark:text-orange-400">Due</span>
                                @else
                                    <span class="inline-block px-2.5 py-1 text-[11px] font-bold rounded-full bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400">Unpaid</span>
                                @endif
                            </td>

                            {{-- Date --}}
                            <td class="px-6 py-4">
                                <span class="text-[12px] text-slate-500 dark:text-slate-400">{{ $order->created_at->format('M d, Y') }}</span>
                            </td>

                            {{-- Options --}}
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    {{-- View (Green) --}}
                                    @can('view_orders')
                                    <a href="{{ route('admin.orders.show', $order) }}" title="View" class="w-9 h-9 flex items-center justify-center rounded-full bg-teal-100 text-teal-600 hover:bg-teal-200 transition-colors dark:bg-teal-900/30 dark:text-teal-400 dark:hover:bg-teal-900/50">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    </a>
                                    {{-- Download Invoice (Blue) --}}
                                    <a href="{{ route('admin.orders.invoice', $order) }}" title="Download Invoice" class="w-9 h-9 flex items-center justify-center rounded-full bg-orange-100 text-orange-600 hover:bg-orange-200 transition-colors dark:bg-orange-900/30 dark:text-orange-400 dark:hover:bg-orange-900/50">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                    </a>
                                    @endcan
                                    {{-- Delete (Red) - only pending/cancelled --}}
                                    @can('delete_orders')
                                    @if (in_array($order->status, ['pending', 'cancelled']))
                                        <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" class="inline" onsubmit="return confirm('Delete this order? Stock will be restored.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete" class="w-9 h-9 flex items-center justify-center rounded-full bg-red-100 text-red-600 hover:bg-red-200 transition-colors dark:bg-red-900/30 dark:text-red-400 dark:hover:bg-red-900/50">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </form>
                                    @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-20 text-center">
                                <div class="flex flex-col items-center justify-center text-slate-400">
                                    <svg class="w-12 h-12 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                    <p class="text-sm font-medium">No orders found</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 dark:bg-slate-800/50 dark:border-slate-700/50">
                {{ $orders->links() }}
            </div>
        @endif

