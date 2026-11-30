{{-- Product results table + pagination. Swapped in by inlineSearch (AJAX); included by index.blade.php for the no-JS path. --}}
<span class="hidden" data-total="{{ $products->total() }}"></span>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-6 py-4 w-10">
                            @can('delete_products')
                            <input type="checkbox" class="check-all rounded border-slate-300 text-orange-600 focus:ring-orange-500 dark:border-slate-600" onchange="toggleAll(this)">
                            @endcan
                        </th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Name</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Info</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Total Stock</th>
                        <th class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Options</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50" x-data="{ expanded: null }">
                    @forelse ($products as $product)
                        {{-- Main Row --}}
                        <tr class="hover:bg-slate-50/50 transition-colors group dark:hover:bg-slate-800/30">
                            {{-- Checkbox --}}
                            <td class="px-6 py-4">
                                @can('delete_products')
                                <input type="checkbox" class="check-one rounded border-slate-300 text-orange-600 focus:ring-orange-500 dark:focus:ring-orange-600 dark:border-slate-600" value="{{ $product->id }}">
                                @endcan
                            </td>

                            {{-- Name: + button, image, name --}}
                            <td class="px-6 py-4 max-w-[250px]">
                                <div class="flex items-center gap-3">
                                    {{-- + Expand Button (all products) --}}
                                    <button type="button" @click="expanded = expanded === {{ $product->id }} ? null : {{ $product->id }}" class="flex-shrink-0 w-6 h-6 flex items-center justify-center rounded border border-slate-200 text-orange-500 hover:bg-orange-50 transition-colors dark:border-slate-600 dark:hover:bg-orange-900/20">
                                        <svg x-show="expanded !== {{ $product->id }}" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                        <svg x-show="expanded === {{ $product->id }}" x-cloak class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path></svg>
                                    </button>

                                    {{-- Product Image --}}
                                    <div class="w-12 h-12 rounded-lg overflow-hidden bg-slate-100 ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-slate-700 flex-shrink-0">
                                        <img src="{{ product_thumb($product) }}" alt="" class="w-full h-full object-cover">
                                    </div>

                                    {{-- Product Name --}}
                                    <span class="text-sm font-medium text-slate-700 group-hover:text-orange-600 transition-colors dark:text-slate-200 dark:group-hover:text-orange-400 product-name" title="{{ $product->name }}">{{ $product->name }}</span>
                                </div>
                            </td>

                            {{-- Info --}}
                            <td class="px-6 py-4">
                                <div class="space-y-1 text-[12px]">
                                    <div><span class="font-bold text-slate-600 dark:text-slate-300">Num of Sale:</span> <span class="font-bold text-slate-800 dark:text-white">{{ $product->num_of_sale }} Times</span></div>
                                    <div><span class="font-bold text-slate-600 dark:text-slate-300">Selling Price:</span> <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ format_price($product->sale_price ?: $product->price) }}</span></div>
                                    <div><span class="font-bold text-slate-600 dark:text-slate-300">Buying Price:</span> <span class="font-bold text-orange-600 dark:text-orange-400">{{ format_price($product->buying_price) }}</span></div>
                                </div>
                            </td>

                            {{-- Total Stock --}}
                            <td class="px-6 py-4">
                                @php
                                    $isLow = false;
                                    $isOut = false;
                                @endphp
                                @if ($product->variant_product && $product->variations->count())
                                    {{-- Variant products: show each variant stock --}}
                                    <div class="space-y-1">
                                        @foreach ($product->variations as $variation)
                                            <div class="text-[12px] text-slate-600 dark:text-slate-400">
                                                {{ $variation->variant }} -{{ format_quantity($variation->qty) }}
                                            </div>
                                        @endforeach
                                    </div>
                                    @php
                                        $totalStock = $product->variations->sum('qty');
                                        $isLow = $product->track_stock && $totalStock > 0 && $totalStock <= $product->low_stock_threshold;
                                        $isOut = $product->track_stock && $totalStock <= 0;
                                    @endphp
                                @else
                                    {{-- Simple product: show number --}}
                                    @php
                                        $totalStock = $product->stock_qty;
                                        $isLow = $product->track_stock && $totalStock > 0 && $totalStock <= $product->low_stock_threshold;
                                        $isOut = $product->track_stock && $totalStock <= 0;
                                    @endphp
                                    <span class="text-sm font-bold text-slate-700 dark:text-slate-200">{{ format_quantity($totalStock) }}</span>
                                @endif
                                @if ($isOut)
                                    <span class="inline-block ml-2 px-2 py-0.5 bg-red-500 text-white text-[10px] font-bold rounded dark:bg-red-600">Out of Stock</span>
                                @elseif ($isLow)
                                    <span class="inline-block ml-2 px-2 py-0.5 bg-red-500 text-white text-[10px] font-bold rounded dark:bg-red-600">Low</span>
                                @endif
                            </td>

                            {{-- Options --}}
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    {{-- View (Green) --}}
                                    <a href="{{ route('product.show', $product->slug) }}" target="_blank" title="View" class="w-9 h-9 flex items-center justify-center rounded-full bg-teal-100 text-teal-600 hover:bg-teal-200 transition-colors dark:bg-teal-900/30 dark:text-teal-400 dark:hover:bg-teal-900/50">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    </a>
                                    @can('edit_products')
                                    {{-- Edit (Blue) --}}
                                    <a href="{{ route('admin.products.edit', $product) }}" title="Edit" class="w-9 h-9 flex items-center justify-center rounded-full bg-orange-100 text-orange-600 hover:bg-orange-200 transition-colors dark:bg-orange-900/30 dark:text-orange-400 dark:hover:bg-orange-900/50">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </a>
                                    {{-- Label (Blue) --}}
                                    <a href="{{ route('admin.products.label', $product) }}" target="_blank" title="Print Label" class="w-9 h-9 flex items-center justify-center rounded-full bg-blue-100 text-blue-600 hover:bg-blue-200 transition-colors dark:bg-blue-900/30 dark:text-blue-400 dark:hover:bg-blue-900/50">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                    </a>
                                    @endcan
                                    {{-- Delete (Red) --}}
                                    @can('delete_products')
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="inline" onsubmit="return confirm('Delete this product?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete" class="w-9 h-9 flex items-center justify-center rounded-full bg-red-100 text-red-600 hover:bg-red-200 transition-colors dark:bg-red-900/30 dark:text-red-400 dark:hover:bg-red-900/50">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>

                        {{-- Expand Row (all products) --}}
                        <tr x-show="expanded === {{ $product->id }}" x-cloak x-transition class="bg-slate-50/80 dark:bg-slate-800/20">
                            <td colspan="5" class="px-6 py-0">
                                <div class="py-4 pl-24">
                                    {{-- Toggle Grid --}}
                                    <div class="grid grid-cols-4 gap-6 max-w-3xl">
                                            {{-- Added By --}}
                                            <div>
                                                <label class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Added By</label>
                                                <p class="text-sm font-medium text-slate-700 dark:text-slate-200 mt-1">{{ $product->user->name ?? 'Admin' }}</p>
                                            </div>
                                            {{-- Todays Deal --}}
                                            <div>
                                                <label class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Todays Deal</label>
                                                <div class="mt-1">
                                                    @can('edit_products')
                                                    <button type="button" onclick="toggleTodaysDeal({{ $product->id }}, this)" class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors {{ $product->todays_deal ? 'bg-orange-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                        <span class="inline-block h-3.5 w-3.5 rounded-full bg-white transition-transform {{ $product->todays_deal ? 'translate-x-4' : 'translate-x-0.5' }}"></span>
                                                    </button>
                                                    @else
                                                    <span class="text-xs font-semibold {{ $product->todays_deal ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500' }}">{{ $product->todays_deal ? 'On' : 'Off' }}</span>
                                                    @endcan
                                                </div>
                                            </div>
                                            {{-- Published --}}
                                            <div>
                                                <label class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Published</label>
                                                <div class="mt-1">
                                                    @can('edit_products')
                                                    <button type="button" onclick="toggleActive({{ $product->id }}, this)" class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors {{ $product->is_active ? 'bg-orange-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                        <span class="inline-block h-3.5 w-3.5 rounded-full bg-white transition-transform {{ $product->is_active ? 'translate-x-4' : 'translate-x-0.5' }}"></span>
                                                    </button>
                                                    @else
                                                    <span class="text-xs font-semibold {{ $product->is_active ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500' }}">{{ $product->is_active ? 'On' : 'Off' }}</span>
                                                    @endcan
                                                </div>
                                            </div>
                                            {{-- Online: on = storefront + Quick Sell, off = Quick Sell only --}}
                                            <div>
                                                <label class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider" title="On: sold on the storefront and in Quick Sell. Off: Quick Sell only.">Online</label>
                                                <div class="mt-1">
                                                    @can('edit_products')
                                                    <button type="button" onclick="toggleOnline({{ $product->id }}, this)" title="{{ $product->online ? 'Sold on storefront and Quick Sell' : 'Quick Sell only' }}" class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors {{ $product->online ? 'bg-orange-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                        <span class="inline-block h-3.5 w-3.5 rounded-full bg-white transition-transform {{ $product->online ? 'translate-x-4' : 'translate-x-0.5' }}"></span>
                                                    </button>
                                                    @else
                                                    <span class="text-xs font-semibold {{ $product->online ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500' }}">{{ $product->online ? 'On' : 'Off' }}</span>
                                                    @endcan
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-20 text-center">
                                <div class="flex flex-col items-center justify-center text-slate-400">
                                    <svg class="w-12 h-12 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-14L4 7m8 4v10M4 7v10l8 4"></path></svg>
                                    <p class="text-sm font-medium">No products found</p>
                                    @can('create_products')
                                    <a href="{{ route('admin.products.create') }}" class="text-orange-600 text-xs font-bold mt-2 hover:underline uppercase">Add your first product</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 dark:bg-slate-800/50 dark:border-slate-700/50">
                {{ $products->links() }}
            </div>
        @endif

