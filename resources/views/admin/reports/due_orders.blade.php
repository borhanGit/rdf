@extends('layouts.admin')

@section('admin-content')

    {{-- Success / Error Messages --}}
    @if (session('success'))
        <div class="mb-5 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-400">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M5 13l4 4L19 7"/>
            </svg>

            <span class="font-medium">
                {{ session('success') }}
            </span>
        </div>
    @endif

    @if (session('error'))
        <div class="mb-5 flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-400">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M6 18L18 6M6 6l12 12"/>
            </svg>

            <span class="font-medium">
                {{ session('error') }}
            </span>
        </div>
    @endif


    {{-- Customer Header --}}
    <div class="mb-5 rounded-xl border border-neutral-200 bg-white dark:border-slate-700/50 dark:bg-[#1C2434]">
        <div class="flex flex-col gap-4 px-5 py-5 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.reports.due') }}" class="w-8 h-8 flex items-center justify-center rounded-full bg-slate-100 text-slate-600 hover:bg-slate-200 transition-colors dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </a>

                    <div class="flex h-11 w-11 items-center justify-center rounded-full bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M15 19a6 6 0 00-12 0m6-9a4 4 0 100-8 4 4 0 000 8zm8 9v-1a4 4 0 00-3-3.87M17 3.13a4 4 0 010 7.75"/>
                        </svg>
                    </div>

                    <div>
                        <h1 class="text-lg font-bold text-neutral-900 dark:text-white">
                            {{ $customer->name }}
                        </h1>

                        @if ($customer->phone)
                            <p class="mt-0.5 text-sm text-neutral-500 dark:text-slate-400">
                                {{ $customer->phone }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Total Due + Download --}}
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.reports.due-orders.pdf', $customer) }}" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-orange-600 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors dark:bg-orange-900/20 dark:text-orange-400 dark:hover:bg-orange-900/30" title="Download PDF">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                    Download
                </a>

                <div class="rounded-xl border border-rose-100 bg-rose-50 px-5 py-3 text-right dark:border-rose-500/10 dark:bg-rose-500/10">
                    <p class="text-xs font-medium uppercase tracking-wide text-rose-600 dark:text-rose-400">
                        Total Due
                    </p>

                    <p class="mt-0.5 text-2xl font-bold text-rose-700 dark:text-rose-400">
                        {{ format_price($totalDue) }}
                    </p>

                    @if ((float) $customer->previous_due > 0)
                        <p class="mt-0.5 text-xs text-rose-600/80 dark:text-rose-400/80">
                            incl. previous due {{ format_price($customer->previous_due) }}
                        </p>
                    @endif
                </div>
            </div>

        </div>
    </div>


    {{-- Collect Cash — only shown while there is an outstanding due balance --}}
    @if ($totalDue > 0)
    @can('edit_orders')
    <form method="POST" action="{{ route('admin.reports.due-orders.collect', $customer) }}" class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4 dark:bg-[#1C2434] dark:border-slate-700/50">
        @csrf
        <h3 class="font-bold text-slate-800 dark:text-white">Collect Cash</h3>
        <div class="grid sm:grid-cols-3 gap-4">
            <input type="number" name="amount" min="1" max="{{ $totalDue }}" step="1" required placeholder="Amount (max {{ format_price_whole($totalDue) }})"
                class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
            <input type="date" name="date" value="{{ date('Y-m-d') }}"
                class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
            <input type="text" name="note" placeholder="Note (optional)"
                class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm">
        </div>
        <button class="px-6 py-2.5 rounded-xl text-sm font-bold text-white bg-orange-500 hover:bg-orange-600 transition-all">Collect Payment</button>
        @error('message')
            <p class="text-sm text-red-500">{{ $message }}</p>
        @enderror
    </form>
    @endcan
    @endif


    {{-- Due Orders --}}
    <div class="overflow-hidden rounded-xl border border-neutral-200 bg-white dark:border-slate-700/50 dark:bg-[#1C2434]">

        {{-- Table Header --}}
        <div class="flex flex-col gap-3 border-b border-neutral-100 px-5 py-4 dark:border-slate-700/50 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h2 class="font-bold text-neutral-900 dark:text-white">
                    Due Order History
                </h2>

                <p class="mt-0.5 text-xs text-neutral-500 dark:text-slate-400">
                    Outstanding payments for this customer
                </p>
            </div>

            <div class="text-sm text-neutral-500 dark:text-slate-400">
                {{ $dueOrders->total() }}
                {{ Str::plural('order', $dueOrders->total()) }}
            </div>

        </div>


        {{-- Table --}}
        <div class="overflow-x-auto">

            <table class="w-full text-sm">

                <thead class="bg-neutral-50 text-left text-neutral-500 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>

                        <th class="whitespace-nowrap px-5 py-3 font-medium">
                            Order
                        </th>

                        <th class="whitespace-nowrap px-5 py-3 font-medium">
                            Total
                        </th>

                        <th class="whitespace-nowrap px-5 py-3 font-medium">
                            Paid
                        </th>

                        <th class="whitespace-nowrap px-5 py-3 font-medium">
                            Due Amount
                        </th>

                        <th class="whitespace-nowrap px-5 py-3 font-medium">
                            Payment Status
                        </th>

                        <th class="whitespace-nowrap px-5 py-3 font-medium">
                            Date
                        </th>

                        <th class="whitespace-nowrap px-5 py-3 text-right font-medium">
                            Action
                        </th>

                    </tr>
                </thead>


                <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">

                    @if ((float) $customer->previous_due > 0)

                        <tr class="bg-amber-50/50 transition dark:bg-amber-900/10">

                            {{-- Order --}}
                            <td class="px-5 py-4">
                                <span class="font-semibold text-amber-700 dark:text-amber-400">Previous Due</span>
                                <div class="mt-0.5 text-xs text-neutral-400">Carried over balance</div>
                            </td>

                            {{-- Total --}}
                            <td class="whitespace-nowrap px-5 py-4 text-neutral-400">—</td>

                            {{-- Paid --}}
                            <td class="whitespace-nowrap px-5 py-4 text-neutral-400">—</td>

                            {{-- Due Amount --}}
                            <td class="whitespace-nowrap px-5 py-4">
                                <span class="font-bold text-rose-600 dark:text-rose-400">{{ format_price($customer->previous_due) }}</span>
                            </td>

                            {{-- Payment Status --}}
                            <td class="px-5 py-4 text-neutral-400">—</td>

                            {{-- Date --}}
                            <td class="whitespace-nowrap px-5 py-4 text-neutral-400">—</td>

                            {{-- Action --}}
                            <td class="px-5 py-4 text-right text-neutral-400">—</td>

                        </tr>

                    @endif

                    @forelse ($dueOrders as $order)

                        <tr class="transition hover:bg-slate-50/50 dark:hover:bg-slate-800/30">

                            {{-- Order --}}
                            <td class="px-5 py-4">

                                @can('view_orders')
                                <a
                                    href="{{ route('admin.orders.show', $order) }}"
                                    class="font-semibold text-neutral-900 hover:text-orange-600 hover:underline dark:text-white dark:hover:text-orange-400"
                                >
                                    {{ $order->order_number }}
                                </a>
                                @else
                                <span class="font-semibold text-neutral-900 dark:text-white">
                                    {{ $order->order_number }}
                                </span>
                                @endcan

                                <div class="mt-0.5 text-xs text-neutral-400">
                                    {{ $order->order_type === 'pos' ? 'POS Order' : 'Online Order' }}
                                </div>

                            </td>


                            {{-- Total --}}
                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-neutral-900 dark:text-white">
                                {{ format_price($order->total) }}
                            </td>


                            {{-- Paid --}}
                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-emerald-600 dark:text-emerald-400">
                                {{ format_price($order->paid_amount) }}
                            </td>


                            {{-- Due Amount --}}
                            <td class="whitespace-nowrap px-5 py-4">

                                <span class="font-bold text-rose-600 dark:text-rose-400">
                                    {{ format_price($order->due_amount) }}
                                </span>

                            </td>


                            {{-- Payment Status --}}
                            <td class="px-5 py-4">

                                @if ($order->payment_status === 'partial')

                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 dark:bg-amber-400/10 dark:text-amber-400">

                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>

                                        Partial

                                    </span>

                                @else

                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 dark:bg-rose-400/10 dark:text-rose-400">

                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>

                                        Due

                                    </span>

                                @endif

                            </td>


                            {{-- Date --}}
                            <td class="whitespace-nowrap px-5 py-4 text-neutral-500 dark:text-slate-400">

                                {{ $order->created_at?->format('M d, Y') }}

                                <div class="mt-0.5 text-xs text-neutral-400 dark:text-slate-500">
                                    {{ $order->created_at?->format('h:i A') }}
                                </div>

                            </td>


                            {{-- Action --}}
                            <td class="px-5 py-4 text-right">

                                @can('edit_orders')
                                <button
                                    type="button"
                                    onclick="openPaymentModal(
                                        {{ $order->id }},
                                        @js($order->order_number),
                                        {{ (float) $order->due_amount }}
                                    )"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:focus:ring-offset-[#1C2434]"
                                >

                                    <svg
                                        class="h-4 w-4"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 8c-2.21 0-4 1.343-4 3s1.79 3 4 3 4 1.343 4 3-1.79 3-4 3m0-14v2m0 12v2m8-8a8 8 0 11-16 0 8 8 0 0116 0z"
                                        />
                                    </svg>

                                    Pay Due

                                </button>
                                @endcan

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">

                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">

                                    <svg
                                        class="h-6 w-6"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="1.8"
                                            d="M5 13l4 4L19 7"
                                        />
                                    </svg>

                                </div>

                                <h3 class="mt-3 text-sm font-semibold text-neutral-900 dark:text-white">
                                    No outstanding payments
                                </h3>

                                <p class="mt-1 text-sm text-neutral-500 dark:text-slate-400">
                                    This customer has no due or partial orders.
                                </p>

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        @if($dueOrders->hasPages())
            <div class="border-t border-slate-100 dark:border-slate-700/50 px-5 py-4">
                {{ $dueOrders->links() }}
            </div>
        @endif

    </div>


    @include('admin.reports._payment_modal')

@endsection
