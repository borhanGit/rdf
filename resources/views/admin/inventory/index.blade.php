@extends('layouts.admin')

@section('admin-content')
<div class="space-y-5" x-data="inventoryManager()">
    <div class="flex items-center justify-between">
        <h2 class="text-xl font-bold dark:text-white">Stock Management</h2>
        <a href="{{ route('admin.inventory.export', request()->query()) }}" class="bg-neutral-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white px-4 py-2 rounded-lg text-sm font-medium flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a1 1 0 001 1h14a1 1 0 001-1v-1M12 12V3m0 0l-3 3m3-3l3 3"/></path></svg>
            Export CSV
        </a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-[#1C2434] rounded-xl border border-neutral-200 dark:border-slate-700/50 p-5">
            <p class="text-3xl font-bold dark:text-white">{{ $summary['total'] }}</p>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Tracked Products</p>
        </div>
        <a href="{{ route('admin.inventory.index', ['stock' => 'in']) }}" class="bg-white dark:bg-[#1C2434] rounded-xl border border-neutral-200 dark:border-slate-700/50 p-5 hover:shadow-lg transition">
            <p class="text-3xl font-bold text-emerald-600 dark:text-emerald-400">{{ $summary['total'] - $summary['low'] - $summary['out'] }}</p>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">In Stock</p>
        </a>
        <a href="{{ route('admin.inventory.index', ['stock' => 'low']) }}" class="bg-white dark:bg-[#1C2434] rounded-xl border border-neutral-200 dark:border-slate-700/50 p-5 hover:shadow-lg transition">
            <p class="text-3xl font-bold text-amber-600 dark:text-amber-400">{{ $summary['low'] }}</p>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Low Stock</p>
        </a>
        <a href="{{ route('admin.inventory.index', ['stock' => 'out']) }}" class="bg-white dark:bg-[#1C2434] rounded-xl border border-neutral-200 dark:border-slate-700/50 p-5 hover:shadow-lg transition">
            <p class="text-3xl font-bold text-red-600 dark:text-red-400">{{ $summary['out'] }}</p>
            <p class="text-sm text-neutral-500 dark:text-slate-400 mt-1">Out of Stock</p>
        </a>
    </div>

    <form method="GET" action="{{ route('admin.inventory.index') }}" x-data="inlineSearch" data-results="#inventory-results" class="flex flex-wrap gap-2">
        <input type="text" name="q" data-search value="{{ request('q') }}" placeholder="Search products..."
            class="flex-1 max-w-md border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:placeholder-slate-500 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-blue-500">
        <select name="stock" class="border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-sm">
            <option value="">All Stock</option>
            <option value="in" {{ request('stock') === 'in' ? 'selected' : '' }}>In stock</option>
            <option value="low" {{ request('stock') === 'low' ? 'selected' : '' }}>Low stock</option>
            <option value="out" {{ request('stock') === 'out' ? 'selected' : '' }}>Out of stock</option>
        </select>
        <button class="text-white bg-orange-500 hover:bg-orange-600 px-4 py-2 text-sm font-bold rounded-xl transition-all">Filter</button>
    </form>

    {{-- Results region: swapped in-place by inlineSearch --}}
    <div id="inventory-results" data-inline-results>
        @include('admin.inventory._results')
    </div>

    {{-- Stock update modal --}}
    @can('update_inventory')
    <div x-show="modalOpen" x-cloak x-transition.opacity class="fixed inset-0 z-[90] flex items-center justify-center p-4 bg-black/50" @click.self="close()">
        <div x-show="modalOpen" x-transition class="w-full max-w-lg bg-white dark:bg-[#1C2434] rounded-2xl shadow-2xl max-h-[85vh] overflow-y-auto">
            <template x-if="editing">
                <div>
                    <div class="flex items-center justify-between px-6 py-4 border-b border-neutral-200 dark:border-slate-700/50">
                        <div>
                            <h3 class="font-bold text-lg text-slate-800 dark:text-white" x-text="editing.name"></h3>
                            <p class="text-xs text-neutral-500 dark:text-slate-400">Update stock level</p>
                        </div>
                        <button type="button" @click="close()" class="w-8 h-8 flex items-center justify-center rounded-lg text-neutral-400 hover:text-slate-700 hover:bg-neutral-100 dark:hover:bg-slate-700 dark:hover:text-white transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <form method="POST" :action="editing.update_url" class="px-6 py-5 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-neutral-500 dark:text-slate-400 uppercase tracking-wider mb-1">Low Stock Threshold</label>
                            <input type="number" name="low_stock_threshold" min="0" step="0.001" :value="editing.low_stock_threshold" class="w-32 border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-sm">
                        </div>

                        <template x-if="editing.variant">
                            <div>
                                <label class="block text-xs font-bold text-neutral-500 dark:text-slate-400 uppercase tracking-wider mb-2">Variation Stock</label>
                                <div class="space-y-2">
                                    <template x-for="v in editing.variations" :key="v.id">
                                        <div class="flex items-center justify-between gap-3 bg-neutral-50 dark:bg-slate-800 border border-neutral-200 dark:border-slate-700 rounded-lg px-3 py-2">
                                            <div class="min-w-0">
                                                <p class="text-sm font-medium text-slate-700 dark:text-slate-200 truncate" x-text="v.variant"></p>
                                                <p class="text-xs text-neutral-400 dark:text-slate-500" x-text="v.sku"></p>
                                            </div>
                                            <input type="number" :name="'variation_qty_' + v.id" :value="v.qty" min="0" step="0.001" class="w-24 border border-neutral-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 rounded-lg px-2 py-1.5 text-sm text-right">
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="! editing.variant">
                            <div>
                                <label class="block text-xs font-bold text-neutral-500 dark:text-slate-400 uppercase tracking-wider mb-1">Current Stock</label>
                                <input type="number" name="stock_qty" :value="editing.stock_qty" min="0" step="0.001" class="w-32 border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-sm">
                            </div>
                        </template>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="close()" class="px-4 py-2 text-sm font-semibold text-neutral-600 dark:text-slate-300 bg-neutral-100 dark:bg-slate-700 rounded-lg hover:bg-neutral-200 dark:hover:bg-slate-600 transition">Cancel</button>
                            <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-orange-500 dark:bg-orange-500 rounded-lg hover:bg-orange-600 dark:hover:bg-orange-600 transition">Save Stock</button>
                        </div>
                    </form>
                </div>
            </template>
        </div>
    </div>
    @endcan
</div>

<script>
    window.inventoryManager = function () {
        return {
            products: [],
            modalOpen: false,
            editing: null,
            init() {
                const el = document.getElementById('inventory-data');
                if (el) {
                    try { this.products = JSON.parse(el.textContent); } catch (e) { this.products = []; }
                }
            },
            open(id) {
                // Re-read the JSON data script: inline search swaps it along
                // with the table, so the page-load copy can be stale.
                const el = document.getElementById('inventory-data');
                if (el) {
                    try { this.products = JSON.parse(el.textContent); } catch (e) { this.products = []; }
                }
                this.editing = this.products.find(p => p.id === id);
                this.modalOpen = true;
            },
            close() {
                this.modalOpen = false;
                this.editing = null;
            },
        };
    };
</script>
@endsection
