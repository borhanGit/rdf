{{-- Inventory results (JSON data script + table + pagination). Swapped in by inlineSearch (AJAX); included by index.blade.php for the no-JS path. --}}
@php
    $inventoryJs = $products->map(function ($p) {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'variant' => (bool) $p->variant_product,
            'stock_qty' => (float) $p->stock_qty,
            'low_stock_threshold' => (float) $p->low_stock_threshold,
            'update_url' => route('admin.inventory.update', $p),
            'variations' => $p->variant_product
                ? $p->variations->map(fn ($v) => [
                    'id' => $v->id,
                    'variant' => $v->variant,
                    'sku' => $v->sku,
                    'qty' => (float) $v->qty,
                ])->all()
                : [],
        ];
    })->values()->all();
@endphp

<script type="application/json" id="inventory-data">@json($inventoryJs)</script>

    <div class="bg-white dark:bg-[#1C2434] rounded-xl border border-neutral-200 dark:border-slate-700/50 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-neutral-50 dark:bg-slate-800/50 text-left text-neutral-500 dark:text-slate-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Product</th>
                    <th class="px-4 py-3 font-medium">SKU</th>
                    <th class="px-4 py-3 font-medium">Current Stock</th>
                    <th class="px-4 py-3 font-medium">Low Threshold</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-slate-700/50">
                @forelse ($products as $product)
                    <tr class="hover:bg-neutral-50 dark:hover:bg-slate-800/30">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ product_thumb($product) }}" alt="" class="w-10 h-10 rounded-lg object-cover">
                                <div>
                                    <p class="font-semibold dark:text-white">{{ $product->name }}</p>
                                    <p class="text-xs text-neutral-500 dark:text-slate-400">{{ $product->category?->name }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-neutral-500 dark:text-slate-400">{{ $product->sku ?? ($product->variations->first()?->sku ?? '—') }}</td>
                        <td class="px-4 py-3">
                            @if ($product->variant_product)
                                <div class="space-y-0.5">
                                    @foreach ($product->variations as $v)
                                        @php
                                            $qv = (float) $v->qty;
                                            $lowT = $product->low_stock_threshold;
                                            $vcls = $qv <= 0
                                                ? 'text-red-600 dark:text-red-400'
                                                : ($qv <= $lowT ? 'text-amber-600 dark:text-amber-400' : 'text-neutral-700 dark:text-slate-200');
                                        @endphp
                                        <div class="text-sm font-medium {{ $vcls }}">{{ $v->variant }} - {{ format_quantity($v->qty) }}</div>
                                    @endforeach
                                    <div class="text-xs text-neutral-400 dark:text-slate-500">Total: {{ format_quantity($product->totalStock()) }}</div>
                                </div>
                            @else
                                <span class="font-bold text-lg {{ $product->stock_qty <= 0 ? 'text-red-600 dark:text-red-400' : ($product->isLowStock() ? 'text-amber-600 dark:text-amber-400' : 'text-neutral-900 dark:text-white') }}">
                                    {{ format_quantity($product->stock_qty, $product->unit) }}
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 dark:text-slate-300">{{ format_quantity($product->low_stock_threshold) }}</td>
                        <td class="px-4 py-3">
                            @if ($product->isOutOfStock())
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">Out of Stock</span>
                            @elseif ($product->isLowStock())
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">Low Stock</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">In Stock</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @can('update_inventory')
                            @if ($product->variant_product)
                                <button type="button" @click="open({{ $product->id }})" class="inline-flex items-center gap-1 bg-neutral-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white px-3 py-1.5 rounded-lg text-xs font-medium hover:bg-neutral-700 transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    Update Stock
                                </button>
                            @else
                                <form method="POST" action="{{ route('admin.inventory.update', $product) }}" x-data="{ orig: {{ $product->stock_qty }}, qty: {{ $product->stock_qty }} }" class="inline-flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="low_stock_threshold" value="{{ $product->low_stock_threshold }}">
                                    <input type="number" name="stock_qty" x-model="qty" min="0" step="0.001" class="w-24 border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-lg px-2 py-1.5 text-sm text-right focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-blue-500">
                                    <button type="submit" :disabled="qty == orig" :class="qty == orig ? 'bg-neutral-400 dark:bg-slate-600 cursor-not-allowed' : 'bg-orange-500 hover:bg-orange-600 dark:bg-orange-500 dark:hover:bg-orange-600'" class="text-white px-3 py-1.5 rounded-lg text-xs font-medium transition">Save</button>
                                </form>
                            @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-neutral-500 dark:text-slate-400">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $products->links() }}</div>
