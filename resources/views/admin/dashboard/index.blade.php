@extends('layouts.admin')

@section('admin-content')
{{-- Users without view_dashboard get the full layout with blank content
     (HTTP 200) instead of a 403 error page — proofsell parity. --}}
@can('view_dashboard')
<div class="space-y-8">
    {{-- TODAY --}}
    <section>
        <div class="flex items-center gap-2 mb-4">
            <span class="w-2 h-2 rounded-full bg-orange-500"></span>
            <h2 class="text-sm font-bold text-slate-500 uppercase tracking-widest dark:text-slate-400">Today</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Today's Profit -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-md transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
                <div class="w-14 h-14 rounded-xl bg-green-50 text-green-600 flex items-center justify-center group-hover:bg-green-600 group-hover:text-white transition-colors duration-300 dark:bg-green-900/20 dark:text-green-400 dark:group-hover:bg-green-600 dark:group-hover:text-white">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Today's Profit</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($stats['today_profit']) }}</h3>
                    <p class="text-xs text-slate-400 font-normal mt-1 dark:text-slate-500">Revenue minus cost of goods sold</p>
                </div>
            </div>

            <!-- Today's Due -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-md transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
                <div class="w-14 h-14 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center group-hover:bg-rose-600 group-hover:text-white transition-colors duration-300 dark:bg-rose-900/20 dark:text-rose-400 dark:group-hover:bg-rose-600 dark:group-hover:text-white">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Today's Due</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($stats['today_due']) }}</h3>
                    <p class="text-xs text-slate-400 font-normal mt-1 dark:text-slate-500">Unpaid POS balances</p>
                </div>
            </div>

            <!-- Available Cash -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-md transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
                <div class="w-14 h-14 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center group-hover:bg-teal-600 group-hover:text-white transition-colors duration-300 dark:bg-teal-900/20 dark:text-teal-400 dark:group-hover:bg-teal-600 dark:group-hover:text-white">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h3m-6 4h16a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Available Cash</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($stats['available_cash']) }}</h3>
                    <p class="text-xs text-slate-400 font-normal mt-1 dark:text-slate-500">Money in the cashbox right now</p>
                </div>
            </div>

            <!-- Today's Money -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-md transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
                <div class="w-14 h-14 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center group-hover:bg-violet-600 group-hover:text-white transition-colors duration-300 dark:bg-violet-900/20 dark:text-violet-400 dark:group-hover:bg-violet-600 dark:group-hover:text-white">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7l4-4 4 4m-4-4v18M4 15h4m8 0h4"></path></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Today's Money</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1 dark:text-white">
                        <span class="text-emerald-600 dark:text-emerald-400">{{ format_price($stats['today_cash_in']) }}</span>
                        <span class="text-slate-300 dark:text-slate-600">/</span>
                        <span class="text-red-500 dark:text-red-400">{{ format_price($stats['today_cash_out']) }}</span>
                    </h3>
                    <p class="text-xs text-slate-400 font-normal mt-1 dark:text-slate-500">Cash in / cash out today</p>
                </div>
            </div>
        </div>
    </section>

    {{-- THIS MONTH --}}
    <section>
        <div class="flex items-center gap-2 mb-4">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <h2 class="text-sm font-bold text-slate-500 uppercase tracking-widest dark:text-slate-400">This Month</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Total Sales -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-md transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
                <div class="w-14 h-14 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center group-hover:bg-orange-500 group-hover:text-white transition-colors duration-300 dark:bg-orange-900/20 dark:text-orange-400 dark:group-hover:bg-orange-500 dark:group-hover:text-white">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Total Sales</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($stats['monthly_sales']) }}</h3>
                    <p class="text-xs text-slate-400 font-normal mt-1 dark:text-slate-500">Sales in the current month</p>
                </div>
            </div>

            <!-- Total Payables -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-md transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
                <div class="w-14 h-14 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center group-hover:bg-orange-600 group-hover:text-white transition-colors duration-300 dark:bg-orange-900/20 dark:text-orange-400 dark:group-hover:bg-orange-600 dark:group-hover:text-white">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1m4 0h1M9 13h1m4 0h1M9 17h1m4 0h1"></path></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Total Payables</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($stats['total_payables']) }}</h3>
                    <p class="text-xs text-slate-400 font-normal mt-1 dark:text-slate-500">Money we owe suppliers</p>
                </div>
            </div>

            <!-- Estimated Profit -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-md transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
                <div class="w-14 h-14 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center group-hover:bg-cyan-600 group-hover:text-white transition-colors duration-300 dark:bg-cyan-900/20 dark:text-cyan-400 dark:group-hover:bg-cyan-600 dark:group-hover:text-white">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Net Profit</p>
                    <h3 class="text-2xl font-bold {{ $stats['estimated_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} mt-1">
                        {{ format_price($stats['estimated_profit']) }}
                    </h3>
                    <p class="text-xs text-slate-400 font-normal mt-1 dark:text-slate-500">Sales − Cost of Sold Products − Expenses</p>
                </div>
            </div>

            <!-- Monthly Due -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5 group hover:shadow-md transition-all duration-300 dark:bg-[#1C2434] dark:border-slate-700/50">
                <div class="w-14 h-14 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center group-hover:bg-rose-600 group-hover:text-white transition-colors duration-300 dark:bg-rose-900/20 dark:text-rose-400 dark:group-hover:bg-rose-600 dark:group-hover:text-white">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v9a2 2 0 002 2z"></path></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider dark:text-slate-400">Customer Due</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1 dark:text-white">{{ format_price($stats['monthly_due']) }}</h3>
                    <p class="text-xs text-slate-400 font-normal mt-1 dark:text-slate-500">Unpaid POS balances this month</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Secondary Stats & Charts Row -->
    <div class="flex flex-col lg:flex-row items-start gap-8">
        <!-- Left column: Inventory + Top Sellers -->
        <div class="flex flex-col gap-8 w-full lg:w-1/3">
            <!-- Inventory Alert -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="p-6 border-b border-slate-50 flex items-center justify-between dark:border-slate-700/50">
                <h3 class="font-bold text-slate-800 tracking-tight dark:text-white">Inventory Status</h3>
                @can('view_inventory')
                <a href="{{ route('admin.inventory.index') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 uppercase">Manage</a>
                @endcan
            </div>
            <div class="p-6 space-y-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-2 h-2 rounded-full bg-emerald-500"></div>
                        <span class="text-sm text-slate-600 font-medium dark:text-slate-400">In Stock Products</span>
                    </div>
                    <span class="text-sm font-bold text-slate-800 dark:text-white">{{ $stats['total_products'] - $stats['low_stock'] - $stats['out_of_stock'] }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></div>
                        <span class="text-sm text-slate-600 font-medium dark:text-slate-400">Low Stock Items</span>
                    </div>
                    <span class="text-sm font-bold text-amber-600">{{ $stats['low_stock'] }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-2 h-2 rounded-full bg-red-500"></div>
                        <span class="text-sm text-slate-600 font-medium dark:text-slate-400">Out of Stock</span>
                    </div>
                    <span class="text-sm font-bold text-red-600">{{ $stats['out_of_stock'] }}</span>
                </div>

                <div class="pt-4">
                    <div class="w-full bg-slate-100 rounded-full h-2 dark:bg-slate-700">
                        @php
                            $total = $stats['total_products'] ?: 1;
                            $inStockPercent = (($stats['total_products'] - $stats['out_of_stock']) / $total) * 100;
                        @endphp
                        <div class="bg-orange-500 h-2 rounded-full transition-all duration-1000" style="width: {{ $inStockPercent }}%"></div>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-2 text-center uppercase font-bold tracking-widest">Store Health: {{ round($inStockPercent) }}% Optimized</p>
                </div>
            </div>
        </div>

        <!-- Top Sellers Last 7 Days -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="p-6 border-b border-slate-50 flex items-center justify-between dark:border-slate-700/50">
                <h3 class="font-bold text-slate-800 tracking-tight dark:text-white">Top Selling Products (Last 7 Days)</h3>
                @can('view_reports')
                <a href="{{ route('admin.reports.products') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 uppercase">View Report</a>
                @endcan
            </div>
            <div class="p-6">
                @php
                    $maxQty = $stats['top_sellers']->max('total_qty') ?: 1;
                @endphp
                @forelse ($stats['top_sellers'] as $product)
                    @php
                        $pct = ($product->total_qty / $maxQty) * 100;
                        $imgUrl = $product->product_image;
                    @endphp
                    <div class="mb-4 last:mb-0">
                        <div class="flex items-center gap-3 mb-2">
                            @if ($imgUrl)
                                <img src="{{ $imgUrl }}" alt="{{ $product->product_name }}" class="w-10 h-10 rounded-lg object-cover ring-1 ring-slate-200 dark:ring-slate-700">
                            @else
                                <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 13.5V16a2 2 0 002 2h2"></path></svg>
                                </div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-slate-800 dark:text-slate-200 truncate">{{ $product->product_name }}</p>
                            </div>
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-300 whitespace-nowrap ml-auto pl-2">{{ format_quantity($product->total_qty) }} ×</span>
                        </div>
                        <div class="w-full bg-slate-100 dark:bg-slate-700/50 rounded-full h-2">
                            <div class="bg-orange-500 h-2 rounded-full transition-all duration-1000" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">No sales in the last 7 days.</p>
                @endforelse
            </div>
        </div>
        </div>

        <!-- Right column: Analytics + Recent Orders (same width) -->
        <div class="w-full lg:flex-1 lg:w-2/3 flex flex-col gap-8">
            {{-- Last 7 Days Analytics --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 dark:bg-[#1C2434] dark:border-slate-700/50">
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                        <h3 class="text-sm font-bold text-slate-500 uppercase tracking-widest dark:text-slate-400">Last 7 Days Analytics</h3>
                    </div>
                    <span class="text-xs font-semibold text-slate-400 dark:text-slate-500">
                        Total: <span class="text-slate-700 dark:text-slate-200">{{ format_price(array_sum(array_column($stats['last7_sales'], 'total'))) }}</span>
                    </span>
                </div>

                @php
                    $sales = $stats['last7_sales'];
                    $max = max(array_column($sales, 'total')) ?: 1;
                    $cW = 700; $cH = 260; $cPadT = 24; $cPadB = 46; $cPadX = 28;
                    $cPlotW = $cW - 2 * $cPadX;
                    $cPlotH = $cH - $cPadT - $cPadB;
                    $cN = count($sales);
                    $cStep = $cN > 1 ? $cPlotW / ($cN - 1) : 0;
                    $cPoints = [];
                    foreach ($sales as $i => $d) {
                        $x = $cPadX + $i * $cStep;
                        $y = $cPadT + $cPlotH * (1 - ($d['total'] / $max));
                        $cPoints[] = [
                            'x' => $x, 'y' => $y,
                            'label' => $d['label'], 'date' => $d['date'],
                            'total' => $d['total'], 'display' => format_price($d['total']),
                        ];
                    }
                    $cLine = collect($cPoints)->map(fn($p) => $p['x'].','.$p['y'])->implode(' ');
                    $cArea = 'M '.$cPoints[0]['x'].','.($cPadT + $cPlotH)
                        .' L '.collect($cPoints)->map(fn($p) => $p['x'].','.$p['y'])->implode(' L ')
                        .' L '.$cPoints[$cN - 1]['x'].','.($cPadT + $cPlotH).' Z';
                @endphp

                <div x-data='{ hover: null, pts: {{ json_encode($cPoints) }} }' class="relative">
                    <svg viewBox="0 0 {{ $cW }} {{ $cH }}" class="w-full h-auto" role="img" aria-label="Last 7 days sales">
                        <defs>
                            <linearGradient id="analyticsArea" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.30"/>
                                <stop offset="100%" stop-color="#3b82f6" stop-opacity="0"/>
                            </linearGradient>
                        </defs>

                        @for ($g = 0; $g <= 3; $g++)
                            @php $gy = $cPadT + $cPlotH * ($g / 3); @endphp
                            <line x1="{{ $cPadX }}" y1="{{ $gy }}" x2="{{ $cW - $cPadX }}" y2="{{ $gy }}" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="3 4" class="dark:stroke-slate-700"/>
                        @endfor

                        <path d="{{ $cArea }}" fill="url(#analyticsArea)"/>
                        <polyline points="{{ $cLine }}" fill="none" stroke="#3b82f6" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="dark:stroke-cyan-400"/>

                        @foreach ($cPoints as $i => $p)
                            <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="4.5" fill="#ffffff" stroke="#3b82f6" stroke-width="3"
                                :fill="hover === {{ $i }} ? '#3b82f6' : '#ffffff'"
                                class="cursor-pointer transition-all duration-200"
                                @mouseenter="hover = {{ $i }}" @mouseleave="hover = null"></circle>
                        @endforeach

                        @foreach ($cPoints as $p)
                            <text x="{{ $p['x'] }}" y="{{ $cH - 22 }}" text-anchor="middle" style="font-size:12px;font-weight:600;" class="fill-slate-400">{{ $p['label'] }}</text>
                            <text x="{{ $p['x'] }}" y="{{ $cH - 6 }}" text-anchor="middle" style="font-size:10px;" class="fill-slate-300">{{ $p['date'] }}</text>
                        @endforeach
                    </svg>

                    <div x-cloak x-show="hover !== null"
                         class="absolute z-10 -translate-x-1/2 -translate-y-full px-3 py-2 rounded-xl bg-slate-800 text-white text-xs shadow-xl pointer-events-none"
                         :style="`left:${pts[hover].x/{{ $cW }}*100}%; top:${pts[hover].y/{{ $cH }}*100}%;`">
                        <p class="font-semibold" x-text="pts[hover].label + ' · ' + pts[hover].date"></p>
                        <p class="font-bold text-sm" x-text="pts[hover].display"></p>
                    </div>
                </div>
            </div>

            <!-- Recent Orders card -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
            <div class="p-6 border-b border-slate-50 flex items-center justify-between dark:border-slate-700/50">
                <div>
                    <h3 class="font-bold text-slate-800 tracking-tight dark:text-white">Recent Orders</h3>
                    <p class="text-xs text-slate-400 mt-1 dark:text-slate-500">Review your latest transactions</p>
                </div>
                @can('view_orders')
                <a href="{{ route('admin.orders.index') }}" class="px-4 py-2 bg-slate-50 text-slate-600 text-xs font-bold rounded-lg hover:bg-slate-100 transition-colors dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700">VIEW ALL</a>
                @endcan
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Order ID</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Customer</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Amount</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Status</th>
                            <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                        @forelse ($recentOrders as $order)
                            <tr class="hover:bg-slate-50/50 transition-colors dark:hover:bg-slate-800/30">
                                <td class="px-6 py-4">
                                    <span class="text-sm font-bold text-slate-700 dark:text-slate-200">#{{ $order->order_number }}</span>
                                    <p class="text-[10px] text-slate-400 mt-0.5 dark:text-slate-500">{{ $order->created_at->format('M d, Y') }}</p>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600 font-medium dark:text-slate-400">{{ $order->customer_name }}</td>
                                <td class="px-6 py-4">
                                    <span class="text-sm font-bold text-slate-700 dark:text-slate-200">{{ format_price($order->total) }}</span>
                                    <p class="text-[10px] text-emerald-500 font-bold uppercase tracking-tighter">{{ $order->payment_status }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $statusClasses = [
                                            'pending' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/20 dark:text-amber-400',
                                            'processing' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/20 dark:text-blue-400',
                                            'shipped' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/20 dark:text-purple-400',
                                            'delivered' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-400',
                                            'cancelled' => 'bg-red-100 text-red-700 dark:bg-red-900/20 dark:text-red-400',
                                        ][$order->status] ?? 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-400';
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $statusClasses }}">
                                        {{ $order->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    @can('view_orders')
                                    <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 text-slate-400 hover:bg-orange-500 hover:text-white transition-all duration-300 dark:bg-slate-800 dark:hover:bg-orange-500">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-400 text-sm">No recent transactions found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endcan
@endsection
