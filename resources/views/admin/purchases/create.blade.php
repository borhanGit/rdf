@extends('layouts.admin')

@section('admin-content')
<div x-data="purchaseForm()" class="max-w-4xl mx-auto space-y-5">

    {{-- Header --}}
    <div class="mb-8">
        <a href="{{ route('admin.purchases.index') }}" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            Back to Purchases
        </a>
        <h1 class="text-2xl font-bold text-slate-800 dark:text-white mt-2">New Purchase</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Add bulk products, set quantity & total cost, pick a supplier.</p>
    </div>

    <form method="POST" action="{{ route('admin.purchases.store') }}" id="purchase-form" class="space-y-5">
        @csrf
        <input type="hidden" name="type" :value="purchaseType">

        {{-- STEP 1: PRODUCTS --}}
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700/40 flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-orange-600 to-orange-500 text-white flex items-center justify-center text-sm font-extrabold shadow-lg shadow-orange-500/20">1</span>
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-white leading-tight">Products</h3>
                    <p class="text-[11px] text-slate-400 dark:text-slate-500">Search, add products, set quantity & total cost</p>
                </div>
                <span class="ml-auto inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 text-[11px] font-bold">
                    <span x-text="cart.length"></span> <span x-text="cart.length === 1 ? 'item' : 'items'"></span>
                </span>
            </div>

            <div class="p-6">
                {{-- Purchase Type Toggle --}}
                <div class="flex items-center gap-2 mb-5 p-1 bg-slate-100 dark:bg-slate-800 rounded-xl w-fit">
                    <button type="button" @click="purchaseType = 'normal'" :class="purchaseType === 'normal' ? 'bg-white dark:bg-slate-700 text-orange-600 shadow-sm' : 'text-slate-500 dark:text-slate-400'" class="px-4 py-2 text-xs font-bold rounded-lg transition-all">Products</button>
                    <button type="button" @click="purchaseType = 'custom'" :class="purchaseType === 'custom' ? 'bg-white dark:bg-slate-700 text-orange-600 shadow-sm' : 'text-slate-500 dark:text-slate-400'" class="px-4 py-2 text-xs font-bold rounded-lg transition-all">Custom Items</button>
                </div>

                {{-- Normal: Product search --}}
                <div x-show="purchaseType === 'normal'" x-transition.opacity>
                    <div class="relative" @click.outside="productOpen = false">
                        <input x-ref="productInput" type="text" x-model="productQuery" autocomplete="off"
                        placeholder="Search products by name or SKU..."
                        @focus="productOpen = true; productHighlight = 0"
                        @click="productOpen = true; productHighlight = 0"
                        @input="productOpen = true; productHighlight = 0"
                        @keydown.arrow-down.prevent="productMove(1)"
                        @keydown.arrow-up.prevent="productMove(-1)"
                        @keydown.enter.prevent="productChoose()"
                        @keydown.escape="productOpen = false"
                        class="w-full pl-11 pr-4 py-3 text-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 dark:focus:border-orange-500 transition bg-slate-50 placeholder-slate-400 shadow-inner">
                    <svg class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>

                    <div x-show="productOpen" x-transition.opacity.duration.100ms
                        class="absolute z-30 mt-2 w-full max-h-80 overflow-y-auto custom-scrollbar rounded-2xl border border-slate-100 dark:border-slate-700/60 bg-white dark:bg-slate-800 shadow-xl shadow-slate-900/5 dark:shadow-black/30 py-1.5">
                        <template x-for="(p, i) in filteredProducts" :key="p.id">
                            <button type="button" @click="addProduct(p)"
                                :class="productHighlight === i ? 'bg-orange-50 dark:bg-orange-900/15' : ''"
                                class="w-full flex items-center gap-3 px-3 py-2.5 text-left hover:bg-orange-50 dark:hover:bg-orange-900/15 transition-colors">
                                <template x-if="p.image">
                                    <img :src="p.image" :alt="p.name" class="w-10 h-10 rounded-xl object-cover shrink-0">
                                </template>
                                <template x-if="!p.image">
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-700/50 flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5 text-slate-300 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-14L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    </div>
                                </template>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-slate-800 dark:text-white truncate" x-text="p.name"></p>
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500 truncate" x-text="(p.sku ? p.sku + ' · ' : '') + stockLabel(p)"></p>
                                </div>
                                <div class="text-right shrink-0">
                                    <p class="text-sm font-bold text-orange-600 dark:text-orange-400" x-text="formatPrice(p.buying_price || 0)"></p>
                                    <p class="text-[10px] text-slate-400 dark:text-slate-500" x-text="p.unit ? '/ ' + p.unit : ''"></p>
                                </div>
                                <span class="w-6 h-6 rounded-full bg-orange-500/10 dark:bg-orange-400/10 text-orange-500 flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4"></path></svg>
                                </span>
                            </button>
                        </template>
                        <p x-show="!filteredProducts.length" class="px-4 py-3 text-sm text-slate-400">No products match "<span x-text="productQuery" class="font-semibold"></span>".</p>
                    </div>
                </div>
                </div>

                {{-- Custom: Item name input --}}
                <div x-show="purchaseType === 'custom'" x-transition.opacity>
                    <div class="flex gap-2">
                        <input x-ref="customNameInput" type="text" x-model="customItemName" autocomplete="off"
                            placeholder="Type item name (e.g. Sugar, Flour, Oil)..."
                            @keydown.enter.prevent="addCustomItem()"
                            class="flex-1 pl-4 pr-4 py-3 text-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 dark:focus:border-orange-500 transition bg-slate-50 placeholder-slate-400 shadow-inner">
                        <button type="button" @click="addCustomItem()" class="px-5 py-3 bg-orange-500 text-white text-sm font-bold rounded-2xl hover:bg-orange-600 transition-colors shadow-lg shadow-orange-600/25">Add</button>
                    </div>
                </div>

                {{-- Selected products/items --}}
                <div class="mt-5 space-y-2.5">
                    <div x-show="cart.length === 0" class="text-center py-10 border-2 border-dashed border-slate-100 dark:border-slate-700/50 rounded-2xl">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-50 dark:bg-slate-800/60 flex items-center justify-center">
                            <svg class="w-6 h-6 text-slate-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-14L4 7m8 4v10M4 7v10l8 4"/></svg>
                        </div>
                        <p class="mt-3 text-sm font-semibold text-slate-400 dark:text-slate-500" x-text="purchaseType === 'custom' ? 'No items added yet' : 'No products added yet'"></p>
                        <p class="text-[11px] text-slate-300 dark:text-slate-600 mt-0.5" x-text="purchaseType === 'custom' ? 'Type an item name above and click Add' : 'Search above and click a product to add it'"></p>
                    </div>

                    <template x-for="(item, idx) in cart" :key="item.key">
                        <div class="bg-white dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/50 rounded-2xl p-3.5 shadow-sm">
                            <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.product_id || ''">
                            <input type="hidden" :name="`items[${idx}][product_name]`" :value="item.name">
                            <input type="hidden" :name="`items[${idx}][quantity]`" :value="item.quantity">
                            <input type="hidden" :name="`items[${idx}][unit_cost]`" :value="unitCost(item)">
                            <input type="hidden" :name="`items[${idx}][unit]`" :value="item.unit">

                            <div class="flex items-center gap-2">
                                <p class="text-[13px] font-semibold text-slate-800 dark:text-white truncate flex-1 leading-tight" x-text="item.name"></p>
                                <button type="button" @click="removeItem(item.key)" class="w-6 h-6 flex items-center justify-center rounded-lg text-slate-300 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-all">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>

                            <div class="grid grid-cols-[1fr_1fr_1.4fr] gap-2.5 mt-3 items-start">
                                {{-- Quantity --}}
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Quantity</label>
                                    <div class="flex items-center gap-1">
                                        <button type="button" @click="item.quantity = Math.max(0.001, round3(item.quantity - item.step))" class="w-7 h-8 flex items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-700/60 text-slate-500 hover:bg-red-50 hover:text-red-500 dark:hover:bg-red-900/30 dark:hover:text-red-400 text-sm font-bold select-none">−</button>
                                        <input type="number" x-model.number="item.quantity" step="0.001" min="0.001"
                                            class="w-full text-center text-[12px] font-bold px-1 py-1 border border-slate-100 dark:border-slate-700/50 rounded-lg bg-slate-50 dark:bg-slate-800/60 dark:text-white focus:ring-2 focus:ring-orange-500/30 outline-none">
                                        <button type="button" @click="item.quantity = round3(item.quantity + item.step)" class="w-7 h-8 flex items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-700/60 text-slate-500 hover:bg-orange-50 hover:text-orange-600 dark:hover:bg-orange-900/30 dark:hover:text-orange-400 text-sm font-bold select-none">+</button>
                                    </div>
                                </div>
                                {{-- Unit type --}}
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Type</label>
                                    <select x-model="item.unit" @change="item.step = (item.unit === 'kg' || item.unit === 'ltr') ? 0.001 : 1"
                                        class="w-full px-2 py-1.5 text-[12px] font-bold border border-slate-100 dark:border-slate-700/50 rounded-lg bg-slate-50 dark:bg-slate-800/60 dark:text-white outline-none focus:ring-2 focus:ring-orange-500/30">
                                        <option value="pc">pc</option>
                                        <option value="kg">kg</option>
                                        <option value="ltr">ltr</option>
                                        <option value="dozen">dozen</option>
                                    </select>
                                </div>
                                {{-- Total cost --}}
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Total Cost</label>
                                    <input type="number" x-model.number="item.total_cost" step="1" min="0"
                                        class="w-full text-center text-[12px] font-bold px-1 py-1 border border-slate-100 dark:border-slate-700/50 rounded-lg bg-slate-50 dark:bg-slate-800/60 dark:text-white focus:ring-2 focus:ring-orange-500/30 outline-none">
                                    <p class="text-right text-[10px] text-slate-400 dark:text-slate-500 mt-0.5" x-text="item.quantity > 0 ? formatPrice(item.total_cost / item.quantity) + '/' + item.unit : ''"></p>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- STEP 2: SUPPLIER --}}
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700/40 flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center text-sm font-extrabold shadow-lg shadow-emerald-500/20">2</span>
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-white leading-tight">Supplier</h3>
                    <p class="text-[11px] text-slate-400 dark:text-slate-500">Pick one supplier, or record a cash purchase without one</p>
                </div>
            </div>

            <div class="p-6">
                <div class="relative mb-3">
                    <input type="text" x-model="supplierQuery" autocomplete="off"
                        placeholder="Search suppliers by name or phone..."
                        class="w-full pl-11 pr-4 py-3 text-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-400 dark:focus:border-emerald-500 transition bg-slate-50 placeholder-slate-400 shadow-inner">
                    <svg class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>

                <input type="hidden" name="supplier_id" :value="selectedSupplier ? selectedSupplier.id : ''">

                <div class="max-h-56 overflow-auto custom-scrollbar space-y-1.5 pr-1">
                    {{-- No supplier --}}
                    <button type="button" @click="selectedSupplier = null"
                        :class="!selectedSupplier ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-900/15 ring-2 ring-emerald-500/30' : 'border-slate-100 dark:border-slate-700/50 hover:border-slate-200 dark:hover:border-slate-600'"
                        class="w-full flex items-center gap-3 p-3 rounded-2xl border bg-white dark:bg-slate-800/40 transition-all duration-200">
                        <span class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0" :class="!selectedSupplier ? 'bg-emerald-500 border-emerald-500' : 'border-slate-300 dark:border-slate-600'">
                            <div x-show="!selectedSupplier" class="w-2 h-2 bg-white rounded-full"></div>
                        </span>
                        <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">Cash purchase</span>
                        <span class="text-[11px] text-slate-400 dark:text-slate-500">(no supplier)</span>
                    </button>

                    {{-- Supplier list --}}
                    <template x-for="s in filteredSuppliers" :key="s.id">
                        <button type="button" @click="selectedSupplier = s"
                            :class="selectedSupplier && selectedSupplier.id === s.id ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-900/15 ring-2 ring-emerald-500/30' : 'border-slate-100 dark:border-slate-700/50 hover:border-slate-200 dark:hover:border-slate-600'"
                            class="w-full flex items-center gap-3 p-3 rounded-2xl border bg-white dark:bg-slate-800/40 transition-all duration-200">
                            <span class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0" :class="selectedSupplier && selectedSupplier.id === s.id ? 'bg-emerald-500 border-emerald-500' : 'border-slate-300 dark:border-slate-600'">
                                <div x-show="selectedSupplier && selectedSupplier.id === s.id" class="w-2 h-2 bg-white rounded-full"></div>
                            </span>
                            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center text-xs font-bold shrink-0" x-text="initials(s.name)"></span>
                            <span class="flex-1 min-w-0 text-left">
                                <span class="block text-sm font-semibold text-slate-800 dark:text-white truncate" x-text="s.name"></span>
                                <span class="block text-[11px] text-slate-400 dark:text-slate-500 truncate" x-text="s.phone || 'No phone'"></span>
                            </span>
                        </button>
                    </template>

                    <p x-show="!filteredSuppliers.length" class="px-3 py-3 text-sm text-slate-400">No suppliers match "<span x-text="supplierQuery" class="font-semibold"></span>".</p>
                </div>
            </div>
        </div>

        {{-- STEP 3: PAYMENT --}}
        <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700/40 flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white flex items-center justify-center text-sm font-extrabold shadow-lg shadow-sky-500/20">3</span>
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-white leading-tight">Payment & Record</h3>
                    <p class="text-[11px] text-slate-400 dark:text-slate-500">Date, cash paid & confirm</p>
                </div>
            </div>

            <div class="p-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Purchase Date</label>
                        <input type="date" name="purchase_date" value="{{ date('Y-m-d') }}"
                            class="w-full px-3 py-2.5 text-sm border border-neutral-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Cash Paid</label>
                        <input type="number" name="paid_amount" x-model.number="paidAmount" min="0" step="1" placeholder="0.00"
                            class="w-full px-3 py-2.5 text-sm border border-neutral-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Note</label>
                    <textarea name="note" rows="2" placeholder="Purchase note (optional)"
                        class="w-full px-3 py-2.5 text-sm border border-neutral-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 dark:text-slate-200 placeholder-slate-400 outline-none focus:ring-2 focus:ring-orange-500"></textarea>
                </div>

                <div class="space-y-2.5 pt-2 border-t border-dashed border-slate-100 dark:border-slate-700/50">
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500 dark:text-slate-400">Products Total</span>
                        <span class="font-bold text-slate-800 dark:text-white" x-text="formatPrice(total)"></span>
                    </div>
                    <div class="flex justify-between text-sm" x-show="paidAmount > 0">
                        <span class="text-slate-500 dark:text-slate-400">Cash Paid</span>
                        <span class="font-semibold text-emerald-600 dark:text-emerald-400" x-text="'- ' + formatPrice(Math.min(paidAmount, total))"></span>
                    </div>
                    <div class="flex justify-between items-center pt-2">
                        <span class="text-sm font-bold text-slate-700 dark:text-slate-200">Payable</span>
                        <span class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight" x-text="formatPrice(payable)"></span>
                    </div>
                </div>

                <button type="button" @click="submitPurchase()" :disabled="cart.length === 0"
                    :class="cart.length === 0 ? 'opacity-40 cursor-not-allowed' : 'hover:from-orange-700 hover:to-orange-600 shadow-lg shadow-orange-600/30'"
                    class="w-full py-3.5 rounded-2xl text-white font-bold text-sm bg-gradient-to-r from-orange-600 to-orange-500 transition-all">
                    Record Purchase
                </button>
                <p x-show="cart.length === 0" class="text-center text-[11px] text-slate-400 dark:text-slate-500">Add at least one product to record</p>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
function purchaseForm() {
    return {
        products: @js($products),
        suppliers: @js($suppliers),
        cart: [],
        paidAmount: 0,

        purchaseType: 'normal',
        customItemName: '',

        productQuery: '',
        productOpen: false,
        productHighlight: 0,

        supplierQuery: '',
        selectedSupplier: null,

        get filteredProducts() {
            const q = this.productQuery.trim().toLowerCase();
            if (!q) return this.products;
            return this.products.filter(p =>
                p.name.toLowerCase().includes(q) || (p.sku && p.sku.toLowerCase().includes(q))
            );
        },

        get filteredSuppliers() {
            const q = this.supplierQuery.trim().toLowerCase();
            if (!q) return this.suppliers;
            return this.suppliers.filter(s =>
                s.name.toLowerCase().includes(q) || (s.phone && s.phone.toLowerCase().includes(q))
            );
        },

        get total() {
            return Math.round(this.cart.reduce((sum, item) => sum + (parseFloat(item.total_cost) || 0), 0) * 100) / 100;
        },

        get payable() {
            return Math.max(0, this.total - this.paidAmount);
        },

        productMove(delta) {
            if (!this.productOpen) { this.productOpen = true; return; }
            this.productHighlight = Math.max(0, Math.min(this.productHighlight + delta, this.filteredProducts.length - 1));
        },

        productChoose() {
            const opt = this.filteredProducts[this.productHighlight];
            if (opt) this.addProduct(opt);
        },

        addProduct(product) {
            const key = 'p' + product.id;
            if (this.cart.some(i => i.key === key)) {
                this.showToast(product.name + ' is already added.', 'error');
                return;
            }
            const unit = this.defaultUnit(product);
            this.cart.push({
                key,
                product_id: product.id,
                name: product.name,
                sku: product.sku || '',
                quantity: 1,
                unit: unit,
                step: (unit === 'kg' || unit === 'ltr') ? 0.001 : 1,
                total_cost: parseFloat(product.buying_price || 0) || 0,
            });
            this.showToast(product.name + ' added. Set quantity & total cost.', 'success');
            this.productQuery = '';
            this.productHighlight = 0;
            this.$nextTick(() => {
                if (this.$refs.productInput) this.$refs.productInput.focus();
                this.productOpen = false;
            });
        },

        addCustomItem() {
            const name = this.customItemName.trim();
            if (!name) {
                this.showToast('Type an item name first.', 'error');
                return;
            }
            const key = 'c' + Date.now();
            this.cart.push({
                key,
                product_id: null,
                name: name,
                quantity: 1,
                unit: 'kg',
                step: 0.001,
                total_cost: 0,
            });
            this.showToast(name + ' added. Set quantity & total cost.', 'success');
            this.customItemName = '';
            this.$nextTick(() => { if (this.$refs.customNameInput) this.$refs.customNameInput.focus(); });
        },

        defaultUnit(product) {
            const u = String(product.unit || '').toLowerCase();
            if (u.includes('kg')) return 'kg';
            if (u.includes('ltr') || u.includes('lit')) return 'ltr';
            if (u.includes('doz')) return 'dozen';
            return 'pc';
        },

        unitCost(item) {
            const q = parseFloat(item.quantity) || 0;
            const t = parseFloat(item.total_cost) || 0;
            return q > 0 ? Math.round((t / q) * 100) / 100 : 0;
        },

        removeItem(key) {
            this.cart = this.cart.filter(i => i.key !== key);
        },

        clearCart() {
            if (!confirm('Clear all items from the purchase?')) return;
            this.cart = [];
            this.paidAmount = 0;
        },

        round3(value) {
            return Math.round(parseFloat(value || 0) * 1000) / 1000;
        },

        initials(name) {
            return String(name || '?').split(/\s+/).map(w => w[0]).slice(0, 2).join('').toUpperCase() || '?';
        },

        stockLabel(product) {
            if (!product.track_stock) return 'Untracked';
            if (product.stock_qty <= 0) return 'Out of stock';
            if (product.stock_qty <= (product.low_stock_threshold || 5)) return formatQuantity(product.stock_qty) + ' low';
            return formatQuantity(product.stock_qty) + ' in stock';
        },

        formatPrice(amount) {
            return formatMoney(Math.round(amount));
        },

        submitPurchase() {
            if (this.cart.length === 0) {
                this.showToast('Add products to the purchase first.', 'error');
                return;
            }
            for (const item of this.cart) {
                if (!item.quantity || item.quantity <= 0) {
                    this.showToast('Quantity must be greater than zero for ' + item.name + '.', 'error');
                    return;
                }
                if (parseFloat(item.total_cost) < 0) {
                    this.showToast('Total cost cannot be negative for ' + item.name + '.', 'error');
                    return;
                }
            }
            if (this.paidAmount > this.total) {
                this.showToast('Cash paid cannot exceed the purchase total.', 'error');
                return;
            }
            document.getElementById('purchase-form').submit();
        },

        showToast(message, type) {
            const toast = document.createElement('div');
            const id = 'toast-' + Date.now();
            toast.id = id;
            const gradient = type === 'success' ? 'from-emerald-500 to-emerald-600' : 'from-red-500 to-red-600';
            toast.className = `fixed top-6 left-1/2 -translate-x-1/2 z-[999] pl-4 pr-5 py-3 rounded-2xl shadow-xl flex items-center gap-3 text-sm font-medium text-white bg-gradient-to-r ${gradient} transition-all duration-300`;
            toast.style.transform = 'translateX(-50%) translateY(-20px)';
            toast.style.opacity = '0';
            toast.innerHTML = `<span>${message}</span><button onclick="document.getElementById('${id}').remove()" class="ml-1 text-white/60 hover:text-white transition-colors"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>`;
            document.body.appendChild(toast);
            requestAnimationFrame(() => { toast.style.transform = 'translateX(-50%) translateY(0)'; toast.style.opacity = '1'; });
            setTimeout(() => { toast.style.transform = 'translateX(-50%) translateY(-20px)'; toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 3000);
        },
    };
}
</script>
@endpush
@endsection
