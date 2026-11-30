@extends('layouts.admin')

@section('admin-content')
<style>
    @keyframes posPulse { 0%,100%{box-shadow:0 0 0 0 rgba(37,99,235,.4)} 50%{box-shadow:0 0 0 8px rgba(37,99,235,0)} }
    @keyframes cartBounce { 0%{transform:scale(1)} 50%{transform:scale(1.15)} 100%{transform:scale(1)} }
    .pos-pulse { animation: posPulse 2s infinite; }
    .cart-bounce { animation: cartBounce .3s ease; }
    .pos-card { transition: all .2s cubic-bezier(.4,0,.2,1); }
    .pos-card:hover { transform: translateY(-3px); box-shadow:0 8px 25px -5px rgba(0,0,0,.1), 0 8px 10px -6px rgba(0,0,0,.08); }
    .pos-card:active { transform: translateY(-1px) scale(.98); }
    .pos-glow { box-shadow: inset 0 1px 0 0 rgba(255,255,255,.1); }
    .cart-item-enter { animation: slideIn .25s ease-out; }
    @keyframes slideIn { from{opacity:0;transform:translateX(20px)} to{opacity:1;transform:translateX(0)} }
</style>

<div x-data="posApp()" class="h-full">

    {{-- ═══ Success Toast ═══ --}}
    @if(session('pos_success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 8000)"
            x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-4"
            class="fixed top-6 right-6 z-[999] bg-gradient-to-r from-emerald-500 to-emerald-600 text-white pl-5 pr-4 py-3.5 rounded-2xl shadow-xl shadow-emerald-500/25 flex items-center gap-3 text-sm font-medium backdrop-blur-sm">
            <div class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </div>
            <span>{{ session('pos_success') }}</span>
            @if(session('pos_order_id'))
                <a href="{{ route('admin.orders.receipt', session('pos_order_id')) }}" target="_blank"
                    class="ml-2 px-3 py-1.5 bg-white/20 hover:bg-white/30 rounded-xl text-xs font-bold transition-colors whitespace-nowrap backdrop-blur-sm">
                    🖨️ Print
                </a>
            @endif
            <button @click="show = false" class="ml-1 text-white/60 hover:text-white transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
            x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-4"
            class="fixed top-6 right-6 z-[999] bg-gradient-to-r from-red-500 to-red-600 text-white pl-5 pr-4 py-3.5 rounded-2xl shadow-xl shadow-red-500/25 flex items-center gap-3 text-sm font-medium">
            <div class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
            </div>
            {{ $errors->first('message', $errors->first()) }}
            <button @click="show = false" class="ml-2 text-white/60 hover:text-white transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    @endif

<div class="flex h-full overflow-hidden min-h-0">

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- LEFT: Product Grid                                       --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="flex-1 flex flex-col overflow-hidden bg-gradient-to-br from-white via-white to-slate-50 dark:from-[#1C2434] dark:via-[#1C2434] dark:to-[#1a2236]">

            {{-- Header: Back + Title + Search --}}
            <div class="flex items-center gap-4 px-6 py-4 border-b border-slate-100 dark:border-slate-700/40">
                <a href="{{ route('admin.orders.index') }}" class="w-9 h-9 flex items-center justify-center rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 dark:hover:text-blue-400 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                </a>
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center shadow-lg shadow-blue-500/20">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold dark:text-white leading-tight">Quick Sell</h2>
                        <p class="text-[10px] text-slate-400 dark:text-slate-500 font-medium leading-none mt-0.5">Point of Sale</p>
                    </div>
                </div>

                <div class="flex-1 max-w-lg ml-4 relative">
                    <input type="text" x-model="search" placeholder="Search by name or SKU..."
                        class="w-full pl-11 pr-4 py-2.5 text-sm border-0 rounded-2xl bg-slate-100 dark:bg-slate-800/80 dark:text-slate-200 placeholder-slate-400 focus:ring-2 focus:ring-blue-500/30 focus:bg-white dark:focus:bg-slate-800 outline-none transition-all duration-200 shadow-inner">
                    <svg class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>

                {{-- Category Filter --}}
                <select x-model="categoryFilter" class="px-3 py-2.5 text-xs font-semibold border-0 rounded-2xl bg-slate-100 dark:bg-slate-800/80 dark:text-slate-300 focus:ring-2 focus:ring-blue-500/30 outline-none transition-all cursor-pointer">
                    <option value="">All</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat['id'] }}">{{ $cat['name'] }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Product Grid --}}
            <div class="flex-1 overflow-y-auto p-5 custom-scrollbar">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-3.5">
                    <template x-for="product in filteredProducts" :key="product.id">
                        <div @click="handleProductClick(product)"
                            class="pos-card group relative bg-white dark:bg-slate-800/80 border border-slate-100 dark:border-slate-700/50 rounded-2xl overflow-hidden cursor-pointer hover:border-blue-300 dark:hover:border-blue-500/50"
                                :title="product.name">

                            {{-- Image --}}
                            <div class="aspect-square bg-gradient-to-br from-slate-50 to-slate-100 dark:from-slate-700/30 dark:to-slate-800/50 overflow-hidden relative">
                                <template x-if="product.image">
                                    <img :src="product.image" :alt="product.name" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500 ease-out">
                                </template>
                                <template x-if="!product.image">
                                    <div class="w-full h-full flex items-center justify-center">
                                        <div class="w-16 h-16 rounded-2xl bg-slate-200/80 dark:bg-slate-600/50 flex items-center justify-center">
                                            <svg class="w-8 h-8 text-slate-300 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-14L4 7m8 4v10M4 7v10l8 4"/></svg>
                                        </div>
                                    </div>
                                </template>
                                {{-- Hover overlay --}}
                                <div class="absolute inset-0 bg-gradient-to-t from-blue-600/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                            </div>

                            {{-- Info --}}
                            <div class="p-3">
                                <p class="text-[13px] font-semibold text-slate-800 dark:text-slate-100 truncate leading-tight" x-text="product.name"></p>
                                <div class="flex items-baseline gap-1 mt-1">
                                    <span class="text-sm font-bold text-blue-600 dark:text-blue-400" x-text="product.variant_product ? 'From ' + formatPrice(product.effective_price) : formatPrice(product.effective_price)"></span>
                                    <template x-if="product.unit && product.unit !== 'pcs'">
                                        <span class="text-[10px] text-slate-400 dark:text-slate-500 font-medium" x-text="'/' + product.unit"></span>
                                    </template>
                                </div>

                                {{-- Badges --}}
                                <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                                    <template x-if="product.sales_count > 0">
                                        <span class="inline-flex items-center text-[9px] font-bold px-1.5 py-[2px] rounded-md bg-orange-50 text-orange-600 dark:bg-orange-900/30 dark:text-orange-400" :title="'Sold: ' + product.sales_count + ' times'">
                                            🔥 <span x-text="product.sales_count"></span>
                                        </span>
                                    </template>
                                    <template x-if="product.variant_product">
                                        <span class="inline-flex items-center text-[9px] font-bold px-1.5 py-[2px] rounded-md bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                                            <svg class="w-2.5 h-2.5 mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                                            <span x-text="product.variations.length"></span>
                                        </span>
                                    </template>
                                    <template x-if="!product.variant_product">
                                        <span :class="getStockClass(product)">
                                            <span x-text="getStockLabel(product)"></span>
                                        </span>
                                    </template>
                                    <template x-if="product.unit_type !== 'count'">
                                        <span class="inline-flex items-center text-[9px] font-bold px-1.5 py-[2px] rounded-md bg-purple-50 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400" x-text="product.unit_type === 'weight' ? '⚖' : '🧪'"></span>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Empty state --}}
                <template x-if="filteredProducts.length === 0">
                    <div class="text-center py-24">
                        <div class="w-20 h-20 mx-auto mb-5 rounded-3xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center">
                            <svg class="w-10 h-10 text-slate-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-14L4 7m8 4v10M4 7v10l8 4"/></svg>
                        </div>
                        <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">No products found</p>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">Try a different search or category</p>
                    </div>
                </template>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- RIGHT: Cart Panel                                        --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="w-[480px] border-l border-slate-100 dark:border-slate-700/40 bg-gradient-to-b from-slate-50 via-white to-slate-50 dark:from-[#141c2e] dark:via-[#151E2E] dark:to-[#141c2e] flex flex-col h-full min-h-0">

            {{-- Cart Header --}}
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 dark:border-slate-700/40">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-blue-500/10 dark:bg-blue-400/10 flex items-center justify-center">
                        <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-white leading-tight">Cart</h3>
                        <p class="text-[10px] text-slate-400 dark:text-slate-500 font-medium" x-text="cart.length > 0 ? cart.length + ' item' + (cart.length > 1 ? 's' : '') : 'Empty'"></p>
                    </div>
                    <span x-show="cart.length > 0" x-transition class="ml-1 min-w-[22px] h-[22px] flex items-center justify-center rounded-full bg-blue-600 text-white text-[11px] font-bold px-1.5" x-text="cart.length"></span>
                </div>
                <button @click="clearCart()" x-show="cart.length > 0"
                    class="px-3 py-1.5 text-[11px] font-semibold text-red-500 hover:text-white hover:bg-red-500 dark:hover:bg-red-600 rounded-xl border border-red-200 dark:border-red-800/50 hover:border-red-500 transition-all duration-200">
                    Clear All
                </button>
            </div>

            {{-- ═══ Cart Items + Summary (Scrollable) ═══ --}}
            <div class="flex-1 min-h-0 overflow-y-auto custom-scrollbar">

                {{-- Items Area --}}
                <div class="px-4 pt-3 pb-2 space-y-2">
                    {{-- Empty --}}
                    <template x-if="cart.length === 0">
                        <div class="text-center py-8">
                            <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-slate-100 dark:bg-slate-800/80 flex items-center justify-center">
                                <svg class="w-7 h-7 text-slate-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z"/></svg>
                            </div>
                            <p class="text-sm font-semibold text-slate-400 dark:text-slate-500">Cart is empty</p>
                            <p class="text-[11px] text-slate-300 dark:text-slate-600 mt-0.5">Tap products to add them</p>
                        </div>
                    </template>

                    {{-- Items --}}
                    <template x-for="item in cart" :key="item.cart_key">
                        <div class="cart-item-enter flex items-center gap-3 bg-white dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/50 rounded-2xl p-3 shadow-sm hover:shadow-md transition-all duration-200">
                            {{-- Thumbnail --}}
                            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-slate-50 to-slate-100 dark:from-slate-700/50 dark:to-slate-800/50 overflow-hidden shrink-0">
                                <template x-if="item.image">
                                    <img :src="item.image" class="w-full h-full object-cover">
                                </template>
                                <template x-if="!item.image">
                                    <div class="w-full h-full flex items-center justify-center text-slate-300 dark:text-slate-600">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-14L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    </div>
                                </template>
                            </div>

                            {{-- Details + Quantity Controls --}}
                            <div class="flex-1 min-w-0">
                                <p class="text-[13px] font-semibold text-slate-800 dark:text-white truncate leading-tight" x-text="item.name" :title="item.name + (item.cart_variant ? ' (' + item.cart_variant + ')' : '')"></p>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <template x-if="item.cart_variant">
                                        <span class="inline-block bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 text-[9px] font-bold px-1.5 py-[1px] rounded-md" x-text="item.cart_variant"></span>
                                    </template>
                                    <span class="text-[11px] text-slate-400 dark:text-slate-500 font-medium" x-text="formatPrice(item.effective_price) + '/' + item.unit"></span>
                                </div>
                                {{-- Quantity Controls --}}
                                <div class="flex items-center gap-1 mt-2">
                                    <button @click.stop="updateQuantity(item.cart_key, -1)" class="w-7 h-7 flex items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-700/60 text-slate-500 dark:text-slate-400 hover:bg-red-50 hover:text-red-500 dark:hover:bg-red-900/20 dark:hover:text-red-400 transition-all duration-150 text-sm font-bold select-none">−</button>
                                    <input type="number" :value="item.cart_quantity" @change="setQuantity(item.cart_key, $event.target.value)" @click.stop step="0.01" min="0.01"
                                        class="w-14 text-center text-[12px] font-bold px-1 py-1 border border-slate-100 dark:border-slate-700/50 rounded-lg bg-slate-50 dark:bg-slate-800/60 dark:text-white focus:ring-2 focus:ring-blue-500/30 outline-none transition-all">
                                    <button @click.stop="updateQuantity(item.cart_key, 1)" class="w-7 h-7 flex items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-700/60 text-slate-500 dark:text-slate-400 hover:bg-blue-50 hover:text-blue-600 dark:hover:bg-blue-900/20 dark:hover:text-blue-400 transition-all duration-150 text-sm font-bold select-none">+</button>
                                </div>
                            </div>

                            {{-- Line Total + Remove --}}
                            <div class="text-right shrink-0 flex flex-col items-end">
                                <p class="text-sm font-bold text-slate-800 dark:text-white" x-text="formatPrice(item.effective_price * item.cart_quantity)"></p>
                                <button @click.stop="removeFromCart(item.cart_key)" class="mt-1 w-5 h-5 flex items-center justify-center rounded-md text-slate-300 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 dark:hover:text-red-400 transition-all">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- ═══ Summary Section ═══ --}}
                <template x-if="cart.length > 0">
                    <div class="px-5 pb-3 space-y-0 border-t border-slate-100 dark:border-slate-700/40">

                    {{-- Subtotal --}}
                    <div class="flex justify-between items-center py-2">
                        <span class="text-sm text-slate-500 dark:text-slate-400">Subtotal</span>
                        <span class="text-sm font-bold text-slate-700 dark:text-slate-200" x-text="formatPrice(subtotal)"></span>
                    </div>

                    <div class="border-t border-slate-100 dark:border-slate-700/30"></div>

                    {{-- Discount --}}
                    <div class="flex items-center gap-2 py-2">
                        <span class="text-sm text-slate-500 dark:text-slate-400 w-20 shrink-0">Discount</span>
                        <input type="number" x-model.number="discount" @input="starAutoFilled = false" min="0" step="1" placeholder="0"
                            class="flex-1 px-3 py-2 text-sm border border-slate-100 dark:border-slate-700/50 rounded-xl bg-slate-50 dark:bg-slate-800/60 dark:text-slate-200 focus:ring-2 focus:ring-blue-500/30 outline-none transition-all">
                        <div class="flex rounded-xl border border-slate-100 dark:border-slate-700/50 overflow-hidden shrink-0">
                            <button @click="discountType = 'flat'; starAutoFilled = false" :class="discountType === 'flat' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 hover:bg-slate-100'" class="px-3 py-2 text-xs font-bold transition-all duration-200">৳</button>
                            <button @click="discountType = 'percent'; starAutoFilled = false" :class="discountType === 'percent' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 hover:bg-slate-100'" class="px-3 py-2 text-xs font-bold transition-all duration-200">%</button>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 dark:border-slate-700/30"></div>

                    {{-- Customer --}}
                    <div class="space-y-2 py-2">
                        <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Customer</label>
                        <template x-if="!selectedCustomer">
                            <div class="space-y-2">
                                <div class="relative">
                                    <input type="text" x-model="customerSearch" @input="onCustomerSearch()" placeholder="Search by name or phone..."
                                        class="w-full pl-3 pr-3 py-2.5 text-sm border border-slate-100 dark:border-slate-700/50 rounded-xl bg-slate-50 dark:bg-slate-800/60 dark:text-slate-200 placeholder-slate-400 focus:ring-2 focus:ring-blue-500/30 outline-none transition-all">
                                    {{-- Search Results Dropdown --}}
                                    <div x-show="customerResults.length > 0" x-cloak
                                        class="absolute left-0 right-0 top-full mt-1 bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-700 rounded-xl shadow-xl z-30 max-h-40 overflow-y-auto">
                                        <template x-for="c in customerResults" :key="c.id">
                                            <button @click="selectCustomer(c)" class="w-full text-left px-3 py-2.5 text-sm hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors dark:text-slate-200 border-b border-slate-50 dark:border-slate-700/30 last:border-0">
                                                <span class="font-semibold" x-text="c.name"></span>
                                                <span x-show="c.is_star" class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-gradient-to-br from-amber-400 to-yellow-500 text-white align-middle ml-1"><svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 24 24"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg></span>
                                                <span class="text-slate-400 dark:text-slate-500 text-xs ml-2" x-text="c.phone || c.email || ''"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                                <button @click="showNewCustomerForm = true" type="button"
                                    class="w-full py-2.5 text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/15 rounded-xl hover:bg-blue-100 dark:hover:bg-blue-900/25 transition-all border border-blue-100 dark:border-blue-800/30">
                                    + New Customer
                                </button>
                            </div>
                        </template>
                        <template x-if="selectedCustomer">
                                <div class="flex items-center justify-between bg-blue-50 dark:bg-blue-900/15 border border-blue-100 dark:border-blue-800/30 rounded-xl px-3.5 py-2.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="relative w-8 h-8 rounded-lg bg-blue-500/10 flex items-center justify-center flex-shrink-0">
                                        <span class="text-xs font-bold text-blue-600 dark:text-blue-400" x-text="(selectedCustomer.name || '?')[0].toUpperCase()"></span>
                                        <span x-show="selectedCustomer.is_star" class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-gradient-to-br from-amber-400 to-yellow-500 flex items-center justify-center"><svg class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg></span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-blue-800 dark:text-blue-200 leading-tight" x-text="selectedCustomer.name"></p>
                                        <p class="text-[11px] text-blue-500 dark:text-blue-400" x-text="selectedCustomer.phone || selectedCustomer.email || ''"></p>
                                    </div>
                                </div>
                                <button @click="removeCustomer()" class="w-7 h-7 flex items-center justify-center rounded-lg text-blue-300 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-all">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </template>
                    </div>

                    <div class="border-t border-slate-100 dark:border-slate-700/30"></div>

                    {{-- Note --}}
                    <div class="py-2">
                        <input type="text" x-model="note" placeholder="Sale note (optional)"
                            class="w-full px-3 py-2.5 text-sm border border-slate-100 dark:border-slate-700/50 rounded-xl bg-slate-50 dark:bg-slate-800/60 dark:text-slate-200 placeholder-slate-400 focus:ring-2 focus:ring-blue-500/30 outline-none transition-all">
                    </div>

                    <div class="border-t border-slate-100 dark:border-slate-700/30"></div>

                    {{-- Payment Type --}}
                    <div class="space-y-2 py-2">
                        <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Payment</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button @click="paymentType = 'cash'"
                                :class="paymentType === 'cash' ? 'bg-emerald-500 text-white border-emerald-500 shadow-lg shadow-emerald-500/20' : 'bg-white dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 border-slate-100 dark:border-slate-700/50 hover:border-emerald-300 dark:hover:border-emerald-700'"
                                class="py-3 rounded-xl text-sm font-bold border transition-all duration-200 text-center">
                                💵 Cash
                            </button>
                            <button @click="paymentType = 'due'"
                                :class="paymentType === 'due' ? 'bg-red-500 text-white border-red-500 shadow-lg shadow-red-500/20' : 'bg-white dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 border-slate-100 dark:border-slate-700/50 hover:border-red-300 dark:hover:border-red-700'"
                                class="py-3 rounded-xl text-sm font-bold border transition-all duration-200 text-center">
                                📋 Due
                            </button>
                            <button @click="paymentType = 'partial'"
                                :class="paymentType === 'partial' ? 'bg-amber-500 text-white border-amber-500 shadow-lg shadow-amber-500/20' : 'bg-white dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 border-slate-100 dark:border-slate-700/50 hover:border-amber-300 dark:hover:border-amber-700'"
                                class="py-3 rounded-xl text-sm font-bold border transition-all duration-200 text-center">
                                💰 Partial
                            </button>
                        </div>

                        {{-- Partial Amount Input --}}
                        <template x-if="paymentType === 'partial'">
                            <div class="mt-2 p-3 bg-amber-50 dark:bg-amber-900/10 rounded-xl border border-amber-100 dark:border-amber-800/30">
                                <label class="text-[11px] font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider mb-1.5 block">Amount Paid</label>
                                <input type="number" x-model.number="paidAmount" :max="total" min="0" step="1" placeholder="0.00"
                                    class="w-full px-3 py-2.5 text-sm font-semibold border border-amber-200 dark:border-amber-700/50 rounded-xl bg-white dark:bg-slate-800/60 dark:text-slate-200 focus:ring-2 focus:ring-amber-500/30 outline-none transition-all">
                                <div class="flex justify-between mt-2">
                                    <span class="text-[11px] text-amber-600/70 dark:text-amber-400/70">Due amount</span>
                                    <span class="text-[11px] font-bold text-red-500 dark:text-red-400" x-text="formatPrice(Math.max(0, total - paidAmount))"></span>
                                </div>
                            </div>
                        </template>
                    </div>

                </div>
            </template>

            </div>

            {{-- ═══ Total + Place Sale (Always Visible) ═══ --}}
            <div class="shrink-0 border-t border-slate-100 dark:border-slate-700/40 px-5 py-4 bg-white dark:bg-[#1C2434]">
                <div class="flex justify-between items-center mb-3">
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400">Total</span>
                    <span class="text-2xl font-extrabold text-slate-800 dark:text-white tracking-tight" x-text="formatPrice(total)"></span>
                </div>

                <form id="pos-form" method="POST" action="{{ route('admin.quick-sell.store') }}">
                    @csrf
                    <input type="hidden" name="customer_id" :value="selectedCustomer?.id || ''">
                    <input type="hidden" name="discount" :value="discountType === 'percent' ? (subtotal * discount / 100).toFixed(2) : discount">
                    <input type="hidden" name="payment_type" :value="paymentType">
                    <input type="hidden" name="paid_amount" :value="paymentType === 'partial' ? paidAmount : (paymentType === 'cash' ? total : 0)">
                    <input type="hidden" name="note" :value="note">
                </form>

                <button @click="placeSale()" :disabled="cart.length === 0"
                    :class="cart.length === 0 ? 'opacity-40 cursor-not-allowed bg-slate-300 dark:bg-slate-700' : 'pos-pulse hover:shadow-2xl active:scale-[0.97] bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 shadow-xl shadow-blue-600/30'"
                    class="w-full py-4 rounded-2xl text-white font-bold text-base transition-all duration-200">
                    <span class="flex items-center justify-center gap-2.5">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        Place Sale
                    </span>
                </button>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- MODAL: Variant Picker                                     --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div x-show="showVariantModal" x-cloak
        class="fixed inset-0 z-[80] flex items-center justify-center bg-black/40 backdrop-blur-sm"
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div @click.outside="showVariantModal = false" x-show="showVariantModal"
            class="bg-white dark:bg-[#1C2434] rounded-3xl shadow-2xl w-full max-w-md mx-4 overflow-hidden"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95 translate-y-4" x-transition:enter-end="opacity-100 scale-100 translate-y-0">

            {{-- Header --}}
            <div class="px-6 pt-6 pb-4 border-b border-slate-100 dark:border-slate-700/40 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-lg text-slate-800 dark:text-white" x-text="pendingProduct?.name || ''"></h3>
                    <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">Select a variant below</p>
                </div>
                <button @click="showVariantModal = false" class="w-8 h-8 flex items-center justify-center rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Variant Options --}}
            <div class="p-6 space-y-2 max-h-[50vh] overflow-y-auto custom-scrollbar">
                <template x-if="pendingProduct">
                    <div class="space-y-2">
                        <template x-for="v in pendingProduct.variations" :key="v.variant">
                            <label @click="pendingVariant = v.variant"
                                :class="pendingVariant === v.variant ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/15 ring-2 ring-blue-500/30 shadow-sm' : 'border-slate-100 dark:border-slate-700/50 hover:border-slate-200 dark:hover:border-slate-600 bg-white dark:bg-slate-800/40'"
                                class="flex items-center justify-between p-4 rounded-2xl border cursor-pointer transition-all duration-200">
                                <div class="flex items-center gap-3">
                                    <div :class="pendingVariant === v.variant ? 'bg-blue-600 border-blue-600' : 'bg-white dark:bg-slate-800 border-slate-300 dark:border-slate-600'"
                                        class="w-5 h-5 rounded-full border-2 flex items-center justify-center transition-all duration-200">
                                        <div x-show="pendingVariant === v.variant" class="w-2 h-2 bg-white rounded-full"></div>
                                    </div>
                                    <div>
                                        <span class="text-sm font-semibold dark:text-white" x-text="v.variant"></span>
                                        <span class="text-[11px] text-slate-400 dark:text-slate-500 block mt-0.5" x-text="formatQuantity(v.qty) + ' in stock'"></span>
                                    </div>
                                </div>
                                <span class="text-sm font-bold text-blue-600 dark:text-blue-400" x-text="formatPrice(v.effective_price)"></span>
                            </label>
                        </template>
                    </div>
                </template>
            </div>

            {{-- Actions --}}
            <div class="px-6 pb-6 flex gap-3">
                <button @click="showVariantModal = false" class="flex-1 py-3.5 text-sm font-semibold text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 rounded-2xl hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">Cancel</button>
                <button @click="confirmVariant()" class="flex-1 py-3.5 text-sm font-bold text-white bg-gradient-to-r from-blue-600 to-blue-700 rounded-2xl hover:from-blue-700 hover:to-blue-800 transition-all shadow-lg shadow-blue-600/25">Add to Cart</button>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- MODAL: Quantity Picker (Weight / Volume)                  --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div x-show="showQuantityModal" x-cloak
        class="fixed inset-0 z-[80] flex items-center justify-center bg-black/40 backdrop-blur-sm"
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div @click.outside="showQuantityModal = false" x-show="showQuantityModal"
            class="bg-white dark:bg-[#1C2434] rounded-3xl shadow-2xl w-full max-w-md mx-4 overflow-hidden"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95 translate-y-4" x-transition:enter-end="opacity-100 scale-100 translate-y-0">

            {{-- Header --}}
            <div class="px-6 pt-6 pb-4 border-b border-slate-100 dark:border-slate-700/40 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-lg text-slate-800 dark:text-white" x-text="pendingQtyProduct?.name || ''"></h3>
                    <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">Enter the quantity you need</p>
                </div>
                <button @click="showQuantityModal = false" class="w-8 h-8 flex items-center justify-center rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Preset Amount Buttons --}}
            <div class="p-6 space-y-5">
                <template x-if="pendingQtyProduct">
                    <div>
                        <label class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2.5 block">Quick Select</label>
                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="preset in getPresetAmounts(pendingQtyProduct)" :key="preset.label">
                                <button @click="qtyAmount = preset.amount; qtyUnit = preset.unit"
                                    :class="(qtyAmount == preset.amount && qtyUnit === preset.unit) ? 'bg-blue-600 text-white border-blue-600 shadow-lg shadow-blue-600/20' : 'bg-slate-50 dark:bg-slate-800/60 text-slate-700 dark:text-slate-300 border-slate-100 dark:border-slate-700/50 hover:border-blue-300 dark:hover:border-blue-600'"
                                    class="py-3 rounded-xl text-sm font-bold border transition-all duration-200" x-text="preset.label">
                                </button>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- Custom Amount --}}
                <div>
                    <label class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2.5 block">Custom Amount</label>

                    {{-- Unit toggle: g/kg for weight products, ml/ltr for volume products --}}
                    <div class="flex rounded-xl border border-slate-100 dark:border-slate-700/50 overflow-hidden mb-2 w-fit">
                        <template x-for="u in getUnitChoices(pendingQtyProduct)" :key="u">
                            <button type="button" @click="qtyUnit = u"
                                :class="qtyUnit === u ? 'bg-blue-600 text-white' : 'bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700'"
                                class="px-4 py-1.5 text-xs font-bold transition-all duration-200" x-text="u"></button>
                        </template>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="number" x-model="qtyAmount" step="0.001" min="0.001" placeholder="Enter amount"
                            class="flex-1 px-4 py-3.5 text-xl font-bold border border-slate-100 dark:border-slate-700/50 rounded-2xl bg-slate-50 dark:bg-slate-800/60 dark:text-white text-center focus:ring-2 focus:ring-blue-500/30 outline-none transition-all">
                        <span class="text-sm font-medium text-slate-500 dark:text-slate-400" x-text="qtyUnit"></span>
                    </div>
                    <div class="mt-3 p-3 bg-slate-50 dark:bg-slate-800/40 rounded-xl text-center space-y-1">
                        <div>
                            <span class="text-xs text-slate-400 dark:text-slate-500">= </span>
                            <span class="text-sm font-bold text-blue-600 dark:text-blue-400"
                                x-text="qtyAmount ? convertToBaseUnit(parseFloat(qtyAmount), qtyUnit, pendingQtyProduct?.unit_type) + ' ' + (pendingQtyProduct?.unit || '') : '—'"></span>
                        </div>
                        <div>
                            <span class="text-xs text-slate-400 dark:text-slate-500">Price: </span>
                            <span class="text-sm font-bold text-emerald-600 dark:text-emerald-400"
                                x-text="qtyAmount ? formatPrice(convertToBaseUnit(parseFloat(qtyAmount), qtyUnit, pendingQtyProduct?.unit_type) * (pendingQtyProduct?.effective_price || 0)) : '—'"></span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="px-6 pb-6 flex gap-3">
                <button @click="showQuantityModal = false" class="flex-1 py-3.5 text-sm font-semibold text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 rounded-2xl hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">Cancel</button>
                <button @click="confirmQuantity()" :disabled="!qtyAmount || qtyAmount <= 0"
                    :class="(!qtyAmount || qtyAmount <= 0) ? 'opacity-40 cursor-not-allowed bg-slate-300 dark:bg-slate-700' : ''"
                    class="flex-1 py-3.5 text-sm font-bold text-white bg-gradient-to-r from-blue-600 to-blue-700 rounded-2xl hover:from-blue-700 hover:to-blue-800 transition-all shadow-lg shadow-blue-600/25">Add to Cart</button>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- MODAL: New Customer Quick-Add                             --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div x-show="showNewCustomerForm" x-cloak
        class="fixed inset-0 z-[80] flex items-center justify-center bg-black/40 backdrop-blur-sm"
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div @click.outside="showNewCustomerForm = false" x-show="showNewCustomerForm"
            class="bg-white dark:bg-[#1C2434] rounded-3xl shadow-2xl w-full max-w-md mx-4 overflow-hidden"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95 translate-y-4" x-transition:enter-end="opacity-100 scale-100 translate-y-0">

            {{-- Header --}}
            <div class="px-6 pt-6 pb-4 border-b border-slate-100 dark:border-slate-700/40 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-lg text-slate-800 dark:text-white">New Customer</h3>
                    <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">Quick add for walk-in customers</p>
                </div>
                <button @click="showNewCustomerForm = false" class="w-8 h-8 flex items-center justify-center rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Form --}}
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">Name *</label>
                    <input type="text" x-model="newCustomerName" placeholder="Customer name"
                        class="w-full px-4 py-3 text-sm border border-slate-100 dark:border-slate-700/50 rounded-2xl bg-slate-50 dark:bg-slate-800/60 dark:text-slate-200 placeholder-slate-400 focus:ring-2 focus:ring-blue-500/30 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">Phone *</label>
                    <input type="text" x-model="newCustomerPhone" placeholder="Phone number"
                        class="w-full px-4 py-3 text-sm border border-slate-100 dark:border-slate-700/50 rounded-2xl bg-slate-50 dark:bg-slate-800/60 dark:text-slate-200 placeholder-slate-400 focus:ring-2 focus:ring-blue-500/30 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">Address</label>
                    <input type="text" x-model="newCustomerAddress" placeholder="Optional address"
                        class="w-full px-4 py-3 text-sm border border-slate-100 dark:border-slate-700/50 rounded-2xl bg-slate-50 dark:bg-slate-800/60 dark:text-slate-200 placeholder-slate-400 focus:ring-2 focus:ring-blue-500/30 outline-none transition-all">
                </div>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 text-center">A guest account will be created. Customer can set their password on first login.</p>
            </div>

            {{-- Actions --}}
            <div class="px-6 pb-6 flex gap-3">
                <button @click="showNewCustomerForm = false" class="flex-1 py-3.5 text-sm font-semibold text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 rounded-2xl hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">Cancel</button>
                <button @click="quickAddCustomer()" :disabled="!newCustomerName || !newCustomerPhone"
                    :class="(!newCustomerName || !newCustomerPhone) ? 'opacity-40 cursor-not-allowed bg-slate-300 dark:bg-slate-700' : ''"
                    class="flex-1 py-3.5 text-sm font-bold text-white bg-gradient-to-r from-blue-600 to-blue-700 rounded-2xl hover:from-blue-700 hover:to-blue-800 transition-all shadow-lg shadow-blue-600/25">Create & Select</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function posApp() {
    return {
        // ── Data ──────────────────────────────
        products: @js($products),

        // Cart (synced with session via AJAX)
        cart: @js($posCart),
        subtotal: {{ $posSubtotal }},

        // Search & Filter
        search: '',
        categoryFilter: '',

        // Variant Picker
        showVariantModal: false,
        pendingProduct: null,
        pendingVariant: '',

        // Quantity Picker (weight/volume)
        showQuantityModal: false,
        pendingQtyProduct: null,
        qtyAmount: '',
        qtyUnit: 'g', // NEW: currently selected input unit — 'g'/'kg' for weight, 'ml'/'ltr' for volume

        // Customer
        selectedCustomer: null,
        starAutoFilled: false,
        customerSearch: '',
        customerResults: [],
        searchTimeout: null,
        showNewCustomerForm: false,
        newCustomerName: '',
        newCustomerPhone: '',
        newCustomerAddress: '',

        // Payment
        discount: 0,
        discountType: 'flat',
        paymentType: 'cash',
        paidAmount: 0,
        note: '',

        // ── Computed ──────────────────────────
        get filteredProducts() {
            return this.products.filter(p => {
                const q = this.search.toLowerCase();
                const matchSearch = !q || p.name.toLowerCase().includes(q) || (p.sku && p.sku.toLowerCase().includes(q));
                const matchCategory = !this.categoryFilter || (p.category && p.category.id == this.categoryFilter);
                return matchSearch && matchCategory;
            }).sort((a, b) => (b.sales_count || 0) - (a.sales_count || 0));
        },

        get discountAmount() {
            return this.discountType === 'percent'
                ? this.subtotal * (this.discount / 100)
                : this.discount;
        },

        get total() {
            return Math.max(0, this.subtotal - this.discountAmount);
        },

        // ── Lifecycle ─────────────────────────
        init() {
            this.loadCart();
            this.$watch('subtotal', () => {
                if (this.starAutoFilled) {
                    this.applyStarDiscount();
                }
            });
        },

        // ── Cart Operations (AJAX) ────────────
        async loadCart() {
            try {
                const res = await fetch('{{ route("admin.quick-sell.index") }}', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                // We don't need to parse — the cart is loaded from session on page load
                // But we need to hydrate the cart from the session on first load
                // The controller provides initial data, but since we're using AJAX,
                // we'll sync via a lightweight cart endpoint
            } catch (e) {}
        },

        async doAdd(productId, variant, quantity) {
            try {
                const fd = new FormData();
                fd.append('quantity', quantity);
                if (variant) fd.append('variant', variant);

                const res = await fetch(`/admin/quick-sell/add/${productId}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: fd,
                });

                const data = await res.json();

                if (data.success) {
                    this.cart = data.cart;
                    this.subtotal = parseFloat(data.subtotal);
                    this.showToast(data.message, 'success');
                } else {
                    this.showToast(data.message, 'error');
                }
            } catch (e) {
                this.showToast('Failed to add product.', 'error');
            }
        },

        async removeFromCart(key) {
            try {
                const fd = new FormData();
                const res = await fetch(`/admin/quick-sell/remove/${encodeURIComponent(key)}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: fd,
                });

                const data = await res.json();
                if (data.success) {
                    this.cart = data.cart;
                    this.subtotal = parseFloat(data.subtotal);
                }
            } catch (e) {
                this.showToast('Failed to remove item.', 'error');
            }
        },

        async clearCart() {
            if (!confirm('Clear all items from the cart?')) return;

            try {
                const fd = new FormData();
                const res = await fetch('{{ route("admin.quick-sell.clear-cart") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: fd,
                });

                const data = await res.json();
                if (data.success) {
                    this.cart = data.cart;
                    this.subtotal = 0;
                    this.selectedCustomer = null;
                    this.discount = 0;
                }
            } catch (e) {
                this.showToast('Failed to clear cart.', 'error');
            }
        },

        // ── Product Click Handler ──────────────
        handleProductClick(product) {
            if (product.variant_product) {
                this.pendingProduct = product;
                this.pendingVariant = product.variations[0]?.variant || '';
                this.showVariantModal = true;
                return;
            }

            if (product.unit_type !== 'count') {
                this.pendingQtyProduct = product;
                this.qtyAmount = '';
                this.qtyUnit = product.unit_type === 'weight' ? 'g' : 'ml';
                this.showQuantityModal = true;
                return;
            }

            // Simple count product — add 1 directly
            this.doAdd(product.id, null, 1);
        },

        confirmVariant() {
            const product = this.pendingProduct;
            const variant = this.pendingVariant;
            this.showVariantModal = false;

            if (!variant) {
                this.showToast('Please select a variant.', 'error');
                return;
            }

            if (product.unit_type !== 'count') {
                this.pendingQtyProduct = product;
                this._pendingQtyVariant = variant;
                this.qtyAmount = '';
                this.qtyUnit = product.unit_type === 'weight' ? 'g' : 'ml';
                this.showQuantityModal = true;
                return;
            }

            this.doAdd(product.id, variant, 1);
        },

        confirmQuantity() {
            const product = this.pendingQtyProduct;
            const variant = this._pendingQtyVariant || null;
            const rawAmount = parseFloat(this.qtyAmount);

            if (!rawAmount || rawAmount <= 0) return;

            const quantity = this.convertToBaseUnit(rawAmount, this.qtyUnit, product.unit_type);
            this.showQuantityModal = false;
            this._pendingQtyVariant = null;
            this.doAdd(product.id, variant, quantity);
        },

        // ── Unit Conversion (weight = kg, volume = ltr are the only base units now) ──
        getUnitChoices(product) {
            if (!product) return [];
            if (product.unit_type === 'weight') return ['g', 'kg'];
            if (product.unit_type === 'volume') return ['ml', 'ltr'];
            return [];
        },

        convertToBaseUnit(amount, unit, unitType) {
            if (!amount) return 0;
            if (unitType === 'weight') return unit === 'g' ? amount / 1000 : amount;
            if (unitType === 'volume') return unit === 'ml' ? amount / 1000 : amount;
            return amount;
        },

        getPresetAmounts(product) {
            if (!product) return [];
            if (product.unit_type === 'weight') {
                return [
                    { label: '50g', amount: 50, unit: 'g' },
                    { label: '100g', amount: 100, unit: 'g' },
                    { label: '250g', amount: 250, unit: 'g' },
                    { label: '500g', amount: 500, unit: 'g' },
                    { label: '1 kg', amount: 1, unit: 'kg' },
                ];
            }
            if (product.unit_type === 'volume') {
                return [
                    { label: '50 ml', amount: 50, unit: 'ml' },
                    { label: '100 ml', amount: 100, unit: 'ml' },
                    { label: '250 ml', amount: 250, unit: 'ml' },
                    { label: '500 ml', amount: 500, unit: 'ml' },
                    { label: '1 ltr', amount: 1, unit: 'ltr' },
                ];
            }
            return [];
        },

        // ── Customer Search ────────────────────
        onCustomerSearch() {
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(async () => {
                if (this.customerSearch.length < 2) {
                    this.customerResults = [];
                    return;
                }
                try {
                    const res = await fetch(`/admin/quick-sell/customer/search?q=${encodeURIComponent(this.customerSearch)}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const data = await res.json();
                    this.customerResults = data.customers;
                } catch (e) {
                    this.customerResults = [];
                }
            }, 300);
        },

        selectCustomer(customer) {
            this.selectedCustomer = customer;
            this.customerSearch = '';
            this.customerResults = [];
            // Only clear a previous auto-filled star reward — a manually
            // entered discount must survive selecting a customer.
            if (this.starAutoFilled) {
                this.discount = 0;
                this.starAutoFilled = false;
            }
            this.applyStarDiscount();
        },

        // When a star customer is chosen, auto-fill the discount field with
        // the configured star reward (the very order that crosses the monthly
        // threshold also qualifies). Re-runs whenever the cart subtotal changes
        // so the crossing order keeps the discount as items are added.
        async applyStarDiscount() {
            if (! this.selectedCustomer?.id) {
                return;
            }

            try {
                const res = await fetch(`/admin/quick-sell/star-customer/${this.selectedCustomer.id}?subtotal=${this.subtotal}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();

                if (data.is_star) {
                    this.discountType = data.discount_type === 'percentage' ? 'percent' : 'flat';
                    this.discount = data.discount_value;
                    this.starAutoFilled = true;
                }
            } catch (e) {
                // Non-fatal — leave the discount field as the admin set it.
            }
        },

        removeCustomer() {
            this.selectedCustomer = null;
        },

        async quickAddCustomer() {
            // Frontend validation
            if (!this.newCustomerName || !this.newCustomerName.trim()) {
                this.showToast('Customer name is required.', 'error');
                return;
            }
            if (!this.newCustomerPhone || !this.newCustomerPhone.trim()) {
                this.showToast('Phone number is required.', 'error');
                return;
            }
            const phoneRegex = /^[0-9+\-\s()]{7,30}$/;
            if (!phoneRegex.test(this.newCustomerPhone.trim())) {
                this.showToast('Please enter a valid phone number (7-30 digits).', 'error');
                return;
            }

            try {
                const fd = new FormData();
                fd.append('name', this.newCustomerName.trim());
                fd.append('phone', this.newCustomerPhone.trim());
                if (this.newCustomerAddress) fd.append('address', this.newCustomerAddress.trim());

                const res = await fetch('{{ route("admin.quick-sell.customer.quick-add") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: fd,
                });

                const data = await res.json();

                if (data.success) {
                    this.selectedCustomer = data.customer;
                    this.showNewCustomerForm = false;
                    this.newCustomerName = '';
                    this.newCustomerPhone = '';
                    this.newCustomerAddress = '';
                    this.showToast('Customer created!', 'success');
                } else {
                    this.showToast(data.message || 'Failed to create customer.', 'error');
                }
            } catch (e) {
                const msg = e?.responseJSON?.message || e?.message || 'Failed to create customer.';
                this.showToast(msg, 'error');
            }
        },

        // ── Place Sale ────────────────────────
        placeSale() {
            if (this.cart.length === 0) {
                this.showToast('Add products to the cart first.', 'error');
                return;
            }

            // A customer is required only when money is owed — due or partial
            // sales must be tied to a customer so the credit can be recorded.
            // Cash sales may be placed without a customer (walk-in).
            if (!this.selectedCustomer && this.paymentType !== 'cash') {
                this.showToast('Please select a customer before placing a ' + this.paymentType + ' sale.', 'error');
                return;
            }

            // Partial payment validation
            if (this.paymentType === 'partial') {
                const paid = parseFloat(this.paidAmount) || 0;
                if (paid <= 0) {
                    this.showToast('Enter the amount paid by the customer.', 'error');
                    return;
                }
                if (paid >= this.total) {
                    this.showToast('Partial amount must be less than total. Use Cash for full payment.', 'error');
                    return;
                }
            }

            // Discount validation
            if (this.discount < 0) {
                this.showToast('Discount cannot be negative.', 'error');
                return;
            }
            if (this.discountType === 'flat' && this.discount > this.subtotal) {
                this.showToast('Discount cannot exceed the subtotal.', 'error');
                return;
            }
            if (this.discountType === 'percent' && this.discount > 100) {
                this.showToast('Discount percentage cannot exceed 100%.', 'error');
                return;
            }

            document.getElementById('pos-form').submit();
        },

        // ── Quantity Update (AJAX) ────────────
        async updateQuantity(key, delta) {
            const item = this.cart.find(i => i.cart_key === key);
            if (!item) return;
            const newQty = parseFloat((item.cart_quantity + delta).toFixed(3));
            if (newQty <= 0) {
                this.removeFromCart(key);
                return;
            }
            await this.setQuantity(key, newQty);
        },

        async setQuantity(key, newQty) {
            newQty = parseFloat(parseFloat(newQty).toFixed(3));
            if (newQty <= 0) {
                this.removeFromCart(key);
                return;
            }
            try {
                const fd = new FormData();
                fd.append('quantity', newQty);
                const res = await fetch(`/admin/quick-sell/update-qty/${encodeURIComponent(key)}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: fd,
                });
                const data = await res.json();
                if (data.success) {
                    this.cart = data.cart;
                    this.subtotal = parseFloat(data.subtotal);
                } else {
                    this.showToast(data.message || 'Failed to update quantity.', 'error');
                }
            } catch (e) {
                this.showToast('Failed to update quantity.', 'error');
            }
        },

        // ── Helpers ────────────────────────────
        getStockClass(product) {
            if (product.variant_product) return 'inline-flex items-center text-[9px] font-bold px-1.5 py-[2px] rounded-md bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400';
            if (!product.track_stock) return 'inline-flex items-center text-[9px] font-bold px-1.5 py-[2px] rounded-md bg-slate-50 text-slate-500 dark:bg-slate-700/50 dark:text-slate-400';
            if (product.stock_qty <= 0) return 'inline-flex items-center text-[9px] font-bold px-1.5 py-[2px] rounded-md bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-400';
            if (product.stock_qty <= (product.low_stock_threshold || 5)) return 'inline-flex items-center text-[9px] font-bold px-1.5 py-[2px] rounded-md bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400';
            return 'inline-flex items-center text-[9px] font-bold px-1.5 py-[2px] rounded-md bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400';
        },

        getStockLabel(product) {
            if (product.variant_product) return product.variations.length + ' variants';
            if (!product.track_stock) return 'Untracked';
            if (product.stock_qty <= 0) return 'Out of stock';
            if (product.stock_qty <= (product.low_stock_threshold || 5)) return formatQuantity(product.stock_qty) + ' low';
            return formatQuantity(product.stock_qty) + ' in stock';
        },

        formatPrice(amount) {
            return formatMoney(amount);
        },

        showToast(message, type) {
            const toast = document.createElement('div');
            const id = 'toast-' + Date.now();
            toast.id = id;
            const gradient = type === 'success' ? 'from-emerald-500 to-emerald-600' : 'from-red-500 to-red-600';
            const shadow = type === 'success' ? 'shadow-emerald-500/25' : 'shadow-red-500/25';
            const icon = type === 'success'
                ? '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>'
                : '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>';
            toast.className = `fixed top-6 left-1/2 -translate-x-1/2 z-[999] pl-4 pr-5 py-3 rounded-2xl shadow-xl ${shadow} flex items-center gap-3 text-sm font-medium text-white bg-gradient-to-r ${gradient} transition-all duration-300`;
            toast.style.transform = 'translateX(-50%) translateY(-20px)';
            toast.style.opacity = '0';
            toast.innerHTML = `<div class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center flex-shrink-0">${icon}</div><span>${message}</span><button onclick="document.getElementById('${id}').remove()" class="ml-1 text-white/60 hover:text-white transition-colors"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>`;
            document.body.appendChild(toast);
            requestAnimationFrame(() => { toast.style.transform = 'translateX(-50%) translateY(0)'; toast.style.opacity = '1'; });
            setTimeout(() => { toast.style.transform = 'translateX(-50%) translateY(-20px)'; toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 3000);
        },
    };
}
</script>
@endpush
@endsection
