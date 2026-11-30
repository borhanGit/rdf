@extends('layouts.admin')

@section('admin-content')
<div class="space-y-6">
    {{-- Main Card --}}
    <div class="bg-white rounded-xl border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
        {{-- Header --}}
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700/50">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <a href="{{ route('admin.orders.index') }}" class="w-8 h-8 flex items-center justify-center rounded-full bg-slate-100 text-slate-600 hover:bg-slate-200 transition-colors dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </a>
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white">Order Details</h2>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.orders.invoice', $order) }}" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-orange-600 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors dark:bg-orange-900/20 dark:text-orange-400 dark:hover:bg-orange-900/30" title="Download Invoice">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        Download
                    </a>
                    <a href="{{ route('admin.orders.receipt', $order) }}" target="_blank" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-emerald-600 bg-emerald-50 rounded-lg hover:bg-emerald-100 transition-colors dark:bg-emerald-900/20 dark:text-emerald-400 dark:hover:bg-emerald-900/30" title="Print Receipt (Slip)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Receipt
                    </a>
                    @can('delete_orders')
                    @if (in_array($order->status, ['pending', 'cancelled']))
                        <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" onsubmit="return confirm('Delete this order? Stock will be restored.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-colors dark:bg-red-900/20 dark:text-red-400 dark:hover:bg-red-900/30" title="Delete">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </form>
                    @endif
                    @endcan
                </div>
            </div>
        </div>

        <div class="p-6">
            {{-- Top Controls: Payment Status + Delivery Status + Tracking Code --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                {{-- Payment Status --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Payment Status</label>
                    @can('edit_orders')
                    <form method="POST" action="{{ route('admin.orders.update-payment', $order) }}">
                        @csrf
                        <select name="payment_status" onchange="this.form.submit()" class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm capitalize focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                            @foreach (['unpaid', 'paid'] as $ps)
                                <option value="{{ $ps }}" {{ $order->payment_status === $ps ? 'selected' : '' }}>{{ ucfirst($ps) }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="transaction_id" value="{{ $order->transaction_id }}">
                    </form>
                    @else
                    <input type="text" value="{{ ucfirst($order->payment_status) }}" disabled
                        class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm capitalize bg-slate-50 text-slate-500 cursor-not-allowed dark:bg-slate-800/50 dark:text-slate-400 dark:border-slate-700">
                    @endcan
                </div>

                {{-- Delivery Status --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Delivery Status</label>
                    @can('edit_orders')
                    <form method="POST" action="{{ route('admin.orders.update-status', $order) }}">
                        @csrf
                        <select name="status" onchange="this.form.submit()" class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm capitalize focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                            @foreach (\App\Models\Order::$statuses as $status)
                                <option value="{{ $status }}" {{ $order->status === $status ? 'selected' : '' }}>{{ format_status($status) }}</option>
                            @endforeach
                        </select>
                    </form>
                    @else
                    <input type="text" value="{{ format_status($order->status) }}" disabled
                        class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm bg-slate-50 text-slate-500 cursor-not-allowed dark:bg-slate-800/50 dark:text-slate-400 dark:border-slate-700">
                    @endcan
                </div>

                {{-- Tracking Code --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Tracking Code (optional)</label>
                    @can('edit_orders')
                    <form method="POST" action="{{ route('admin.orders.update-tracking', $order) }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="tracking_code" value="{{ $order->tracking_code }}" placeholder="Enter tracking code"
                            class="flex-1 border border-slate-200 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 dark:placeholder-slate-500">
                        <button type="submit" class="px-4 py-2.5 bg-orange-500 text-white text-sm font-medium rounded-lg hover:bg-orange-600 transition-colors">Save</button>
                    </form>
                    @else
                    <input type="text" value="{{ $order->tracking_code }}" placeholder="—" disabled
                        class="w-full border border-slate-200 rounded-lg px-3 py-2.5 text-sm bg-slate-50 text-slate-500 cursor-not-allowed dark:bg-slate-800/50 dark:text-slate-400 dark:border-slate-700 dark:placeholder-slate-500">
                    @endcan
                </div>
            </div>

            {{-- Customer Info + Order Info --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                {{-- Customer Address (left 2/3) --}}
                <div class="md:col-span-2">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-full bg-orange-100 dark:bg-orange-900/30 flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        </div>
                        <div>
                            <p class="text-[13px] text-slate-500 dark:text-slate-400">{{ $order->customer_email }}</p>
                            <p class="text-[13px] text-slate-600 dark:text-slate-300 mt-1">
                                {{ implode(', ', array_filter([
                                    $order->shipping_address,
                                    ($order->district ?? $order->user?->district)?->name,
                                    ($order->division ?? $order->user?->division)?->name,
                                ])) ?: 'No address provided' }}
                            </p>
                            @if ($order->note)
                                <p class="text-[12px] text-slate-400 dark:text-slate-500 mt-1 italic">Note: {{ $order->note }}</p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Order Info Table (right 1/3) --}}
                <div>
                    <table class="w-full text-sm">
                        <tbody>
                            <tr>
                                <td class="py-1.5 text-slate-500 dark:text-slate-400 font-medium">Order #</td>
                                <td class="py-1.5 text-right font-bold text-blue-600 dark:text-blue-400">{{ $order->order_number }}</td>
                            </tr>
                            <tr>
                                <td class="py-1.5 text-slate-500 dark:text-slate-400 font-medium">Order status</td>
                                <td class="py-1.5 text-right">
@php
                                         $statusColors = [
                                             'pending'      => 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
                                             'confirmed'    => 'bg-amber-100 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400',
                                             'picked_up'    => 'bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400',
                                             'on_the_way'   => 'bg-indigo-100 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400',
                                             'delivered'    => 'bg-emerald-100 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400',
                                             'cancelled'    => 'bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400',
                                         ];
                                     @endphp
                                     <span class="inline-block px-2.5 py-1 text-[11px] font-bold rounded-full {{ $statusColors[$order->status] ?? '' }}">
                                         {{ format_status($order->status) }}
                                     </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="py-1.5 text-slate-500 dark:text-slate-400 font-medium">Order date</td>
                                <td class="py-1.5 text-right text-slate-600 dark:text-slate-300">{{ $order->created_at->format('d-m-Y h:i A') }}</td>
                            </tr>
                            <tr>
                                <td class="py-1.5 text-slate-500 dark:text-slate-400 font-medium">Paid at</td>
                                <td class="py-1.5 text-right text-slate-600 dark:text-slate-300">{{ $order->paid_at?->format('d-m-Y h:i A') }}</td>
                            </tr>
                            <tr>
                                <td class="py-1.5 text-slate-500 dark:text-slate-400 font-medium">Payment method</td>
                                <td class="py-1.5 text-right text-slate-600 dark:text-slate-300 uppercase">{{ $order->payment_method }}</td>
                            </tr>
                            @if ($order->tracking_code)
                                <tr>
                                    <td class="py-1.5 text-slate-500 dark:text-slate-400 font-medium">Tracking Code</td>
                                    <td class="py-1.5 text-right text-blue-600 dark:text-blue-400 font-medium">{{ $order->tracking_code }}</td>
                                </tr>
                            @endif
                            @if ($order->is_delivery_free)
                                <tr>
                                    <td class="py-1.5 text-slate-500 dark:text-slate-400 font-medium">Delivery</td>
                                    <td class="py-1.5 text-right">
                                        <span class="inline-block px-2.5 py-1 text-[11px] font-bold rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">Free Delivery</span>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <hr class="border-slate-100 dark:border-slate-700/50 mb-6">

            {{-- Items Table --}}
            <div class="overflow-x-auto mb-6">
                <table class="w-full text-sm border border-slate-100 dark:border-slate-700/50 rounded-lg overflow-hidden">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/50">
                            <th class="px-5 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest">#</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest" width="10%">Photo</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest">Description</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest">Delivery Type</th>
                            <th class="px-5 py-3 text-center text-[10px] font-bold text-slate-400 uppercase tracking-widest">Qty</th>
                            <th class="px-5 py-3 text-center text-[10px] font-bold text-slate-400 uppercase tracking-widest">Price</th>
                            <th class="px-5 py-3 text-right text-[10px] font-bold text-slate-400 uppercase tracking-widest">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-700/30">
                        @forelse ($order->items as $index => $item)
                            <tr class="hover:bg-slate-50/50 transition-colors dark:hover:bg-slate-800/20">
                                <td class="px-5 py-3 text-slate-400 dark:text-slate-500">{{ $index + 1 }}</td>
                                <td class="px-5 py-3">
                                    @if ($item->product && $item->product->image_thumb)
                                        <img src="{{ $item->product->image_thumb }}" alt="{{ $item->product_name }}" class="w-10 h-10 rounded-lg object-cover border border-slate-100 dark:border-slate-700">
                                    @else
                                        <div class="w-10 h-10 rounded-lg bg-slate-100 flex items-center justify-center dark:bg-slate-800">
                                            <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="font-medium text-slate-700 dark:text-slate-200">{{ $item->product_name }}</span>
                                    @if ($item->variant)
                                        <br>
                                        <small class="text-slate-400 dark:text-slate-500">Variant: {{ $item->variant }}</small>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600 dark:text-slate-300">
                                    @if($order->is_delivery_free)
                                        <span class="inline-block px-2 py-0.5 text-[11px] font-bold rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">Free Delivery</span>
                                    @else
                                        {{ $order->isPos() ? 'POS Sale' : 'Home Delivery' }}
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-center text-slate-600 dark:text-slate-300">{{ format_quantity($item->quantity, $item->product->unit ?? null) }}</td>
                                <td class="px-5 py-3 text-center text-slate-600 dark:text-slate-300">{{ format_price($item->unit_price) }}</td>
                                <td class="px-5 py-3 text-right font-bold text-slate-700 dark:text-slate-200">{{ format_price($item->line_total) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-8 text-center text-slate-400 dark:text-slate-500">No items in this order</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Summary (right-aligned, ProofSell style) --}}
            <div class="flex justify-end">
                <div class="w-full max-w-xs">
                    <table class="w-full text-sm">
                        <tbody>
                            <tr>
                                <td class="py-2 text-slate-500 dark:text-slate-400 font-medium">Sub Total :</td>
                                <td class="py-2 text-right text-slate-700 dark:text-slate-200">{{ format_price($order->subtotal) }}</td>
                            </tr>
                            {{-- <tr>
                                <td class="py-2 text-slate-500 dark:text-slate-400 font-medium">Tax :</td>
                                <td class="py-2 text-right text-slate-700 dark:text-slate-200">{{ format_price(0) }}</td>
                            </tr> --}}
                            @if ($order->cod_charge > 0)
                            <tr>
                                <td class="py-2 text-slate-500 dark:text-slate-400 font-medium">COD Fee{{ $order->delivery_area ? ' ('.($order->delivery_area === 'outside' ? 'Outside' : 'Inside').' Dhaka)' : '' }} :</td>
                                <td class="py-2 text-right text-slate-700 dark:text-slate-200">{{ format_price($order->cod_charge) }}</td>
                            </tr>
                            @endif
                            @if ($order->is_delivery_free)
                            <tr>
                                <td class="py-2 text-slate-500 dark:text-slate-400 font-medium">Delivery :</td>
                                <td class="py-2 text-right font-bold text-emerald-600 dark:text-emerald-400">Free</td>
                            </tr>
                            @endif
                            {{-- <tr>
                                <td class="py-2 text-slate-500 dark:text-slate-400 font-medium">Coupon :</td>
                                <td class="py-2 text-right text-slate-700 dark:text-slate-200">{{ format_price(0) }}</td>
                            </tr> --}}
                            @if ($order->discount > 0)
                                <tr>
                                    <td class="py-2 text-slate-500 dark:text-slate-400 font-medium">Customer Discount :</td>
                                    <td class="py-2 text-right text-red-500 font-medium">-{{ format_price($order->discount) }}</td>
                                </tr>
                            @endif
                            <tr class="border-t-2 border-slate-200 dark:border-slate-700">
                                <td class="py-3 text-slate-700 dark:text-slate-200 font-bold text-base">Total :</td>
                                <td class="py-3 text-right text-slate-800 dark:text-white font-bold text-xl">{{ format_price($order->total) }}</td>
                            </tr>
                            @if ($order->paid_amount > 0)
                                <tr>
                                    <td class="py-1.5 text-slate-500 dark:text-slate-400 font-medium">Paid :</td>
                                    <td class="py-1.5 text-right font-bold text-emerald-600 dark:text-emerald-400">{{ format_price($order->paid_amount) }}</td>
                                </tr>
                            @endif
                            @if ($order->due_amount > 0)
                                <tr>
                                    <td class="py-1.5 text-slate-500 dark:text-slate-400 font-medium">Due :</td>
                                    <td class="py-1.5 text-right font-bold text-orange-600 dark:text-orange-400">{{ format_price($order->due_amount) }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>

                    {{-- Paid / Due Summary --}}
                    @if ($order->due_amount > 0)
                        <div class="mt-4 p-4 rounded-xl bg-orange-50 dark:bg-orange-900/10 border border-orange-200 dark:border-orange-800/30">
                            <div class="flex justify-between items-center mb-3">
                                <div>
                                    <p class="text-xs font-bold text-orange-600 dark:text-orange-400 uppercase tracking-wider">Due Amount</p>
                                    <p class="text-2xl font-bold text-orange-700 dark:text-orange-300 mt-1">{{ format_price($order->due_amount) }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Paid: {{ format_price($order->paid_amount) }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Total: {{ format_price($order->total) }}</p>
                                </div>
                            </div>
                            @can('edit_orders')
                            @if ($order->isPos())
                                <form method="POST" action="{{ route('admin.orders.collect-due', $order) }}" class="flex flex-col gap-2" x-data="{ collectAmount: {{ $order->due_amount }} }">
                                    @csrf
                                    <input type="number" name="amount" x-model="collectAmount" step="1" min="1" max="{{ $order->due_amount }}" placeholder="Amount"
                                        class="border border-orange-200 dark:border-orange-800/30 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-slate-800 dark:text-slate-300 dark:placeholder-slate-500">
                                    <input type="text" name="note" placeholder="Note (optional)" maxlength="500"
                                        class="border border-orange-200 dark:border-orange-800/30 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-slate-800 dark:text-slate-300 dark:placeholder-slate-500">
                                    <button type="submit" onclick="return confirm('Collect this due payment?')"
                                        class="w-full px-5 py-2.5 bg-orange-500 text-white text-sm font-bold rounded-lg hover:bg-orange-600 transition-colors shadow-lg shadow-orange-600/25">
                                        Collect
                                    </button>
                                </form>
                            @else
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">Update payment status to mark as paid once collected.</p>
                            @endif
                            @endcan
                        </div>
                    @else
                        <div class="mt-4 p-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/10 border border-emerald-200 dark:border-emerald-800/30 text-center">
                            <p class="text-sm font-bold text-emerald-600 dark:text-emerald-400">✓ Fully Paid</p>
                            <p class="text-xs text-emerald-500 dark:text-emerald-500 mt-1">Paid: {{ format_price($order->paid_amount) }} / Total: {{ format_price($order->total) }}</p>
                        </div>
                        @endif

                        @if ($order->payments->isNotEmpty())
                            <div class="mt-4">
                                <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Payment History</p>
                                <ul class="space-y-2">
                                    @foreach ($order->payments->sortByDesc('paid_at') as $payment)
                                        <li class="flex items-start justify-between gap-3 text-sm rounded-lg bg-slate-50 dark:bg-slate-800/60 px-3 py-2">
                                            <div class="min-w-0">
                                                <p class="font-semibold text-slate-700 dark:text-slate-200">{{ format_price($payment->amount) }}
                                                    <span class="text-xs font-normal text-slate-400">· {{ $payment->paid_at->format('d M Y, h:i A') }}</span>
                                                </p>
                                                @if ($payment->note)
                                                    <p class="text-slate-500 dark:text-slate-400 break-words mt-0.5">{{ $payment->note }}</p>
                                                @endif
                                            </div>
                                            @if ($payment->creator)
                                                <span class="shrink-0 text-xs text-slate-400">{{ $payment->creator->name }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Print Invoice (hidden, used by JS) --}}
<div id="invoice-area" class="hidden print:block">
    <style>
        @media print {
            body * { visibility: hidden \!important; }
            #invoice-area, #invoice-area * { visibility: visible \!important; }
            #invoice-area { position: absolute; left: 0; top: 0; width: 100%; }
        }
        .inv-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .inv-table th, .inv-table td { padding: 8px 12px; border-bottom: 1px solid #eee; text-align: left; }
        .inv-table th { background: #f8f9fa; font-weight: 600; font-size: 11px; text-transform: uppercase; }
        .inv-table td:last-child, .inv-table th:last-child { text-align: right; }
        .inv-header { border-bottom: 2px solid #333; padding-bottom: 12px; margin-bottom: 20px; }
        .inv-row { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 4px; }
        .inv-total { border-top: 2px solid #333; padding-top: 8px; font-size: 16px; font-weight: bold; }
    </style>
    <div style="max-width: 800px; margin: 0 auto; padding: 40px; font-family: 'Segoe UI', sans-serif; color: #333;">
        <div class="inv-header" style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <h1 style="font-size: 24px; font-weight: 700; margin: 0; color: #1C2434;">INVOICE</h1>
                <p style="font-size: 12px; color: #888; margin: 4px 0 0;">{{ config('app.name', 'Shop') }}</p>
            </div>
            <div style="text-align: right;">
                <p style="font-size: 18px; font-weight: 700; color: #1C2434;">{{ $order->order_number }}</p>
                <p style="font-size: 12px; color: #888; margin: 4px 0 0;">Date: {{ $order->created_at->format('M d, Y') }}</p>
                <p style="font-size: 12px; color: #888;">Status: {{ ucfirst($order->status) }}</p>
            </div>
        </div>

        <div style="display: flex; justify-content: space-between; margin-bottom: 30px;">
            <div>
                <h4 style="font-size: 11px; font-weight: 700; color: #888; text-transform: uppercase; margin: 0 0 8px;">Bill To</h4>
                <p style="font-size: 14px; font-weight: 600; margin: 0;">{{ $order->customer_name }}</p>
                @if ($order->customer_email)<p style="font-size: 12px; color: #666; margin: 2px 0 0;">{{ $order->customer_email }}</p>@endif
                @if ($order->customer_phone)<p style="font-size: 12px; color: #666; margin: 2px 0 0;">{{ $order->customer_phone }}</p>@endif
            </div>
            <div style="text-align: right;">
                <h4 style="font-size: 11px; font-weight: 700; color: #888; text-transform: uppercase; margin: 0 0 8px;">Ship To</h4>
                <p style="font-size: 12px; color: #666; max-width: 300px;">{{ $order->shipping_address ?: 'N/A' }}</p>
            </div>
        </div>

        <table class="inv-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Description</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>
                            {{ $item->product_name }}
                            @if ($item->variant) <span style="font-size:11px; color:#888;">({{ $item->variant }})</span>@endif
                            @if ($item->product_sku) <br><span style="font-size:11px; color:#aaa;">SKU: {{ $item->product_sku }}</span>@endif
                        </td>
                        <td>{{ format_quantity($item->quantity) }}</td>
                        <td>{{ format_price($item->unit_price) }}</td>
                        <td style="font-weight:600;">{{ format_price($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="margin-top: 30px; width: 300px; margin-left: auto;">
            <div class="inv-row"><span>Sub Total :</span><span>{{ format_price($order->subtotal) }}</span></div>
            {{-- <div class="inv-row"><span>Tax :</span><span>{{ format_price(0) }}</span></div> --}}
            @if ($order->cod_charge > 0)
            <div class="inv-row"><span>COD Fee :</span><span>{{ format_price($order->cod_charge) }}</span></div>
            @endif
            <div class="inv-row"><span>Coupon :</span><span>{{ format_price(0) }}</span></div>
            @if ($order->discount > 0)
                <div class="inv-row" style="color: #e53e3e;"><span>Customer Discount :</span><span>-{{ format_price($order->discount) }}</span></div>
            @endif
            <div class="inv-row inv-total"><span>Total :</span><span>{{ format_price($order->total) }}</span></div>
            @if ($order->paid_amount > 0)
                <div class="inv-row" style="margin-top: 8px; color: #38a169;"><span>Paid :</span><span>{{ format_price($order->paid_amount) }}</span></div>
            @endif
            @if ($order->due_amount > 0)
                <div class="inv-row" style="margin-top: 8px; color: #dd6b20;"><span>Due :</span><span>{{ format_price($order->due_amount) }}</span></div>
            @endif
            <div class="inv-row" style="margin-top: 8px;"><span>Payment:</span><span>{{ ucfirst($order->payment_status) }} ({{ strtoupper($order->payment_method) }})</span></div>
        </div>

        <div style="margin-top: 60px; padding-top: 12px; border-top: 1px solid #eee; text-align: center; font-size: 11px; color: #aaa;">
            Thank you for your order\!
        </div>
    </div>
</div>

@push('scripts')
@endpush
@endsection
