<div class="space-y-6">
    <div class="flex items-center justify-between p-4 bg-slate-50 dark:bg-slate-900/50 rounded-2xl border border-slate-100 dark:border-slate-800">
        <div>
            <h3 class="font-bold text-slate-800 dark:text-white">Product Variations</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Enable variations to sell products with different sizes, colors, etc.</p>
        </div>
        <label class="relative inline-flex items-center cursor-pointer">
            <input type="checkbox" x-model="isVariant" class="sr-only peer">
            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-orange-500"></div>
        </label>
    </div>

    <input type="hidden" name="variant_product" x-bind:value="isVariant ? '1' : '0'">

    <template x-if="isVariant">
        <div class="space-y-6 animate-in fade-in slide-in-from-top-2 duration-300">
            <!-- Attribute Selector -->
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-3">1. Select Attributes</label>
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <template x-for="attr in attributes" :key="attr.id">
                        <div class="border rounded-2xl transition-all overflow-hidden"
                            :class="isEnabled(attr.id) ? 'border-orange-500 ring-1 ring-orange-500 dark:ring-orange-900/50 bg-orange-50/30 dark:bg-orange-900/10' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800'">
                            <label class="flex items-center gap-3 p-4 cursor-pointer">
                                <input type="checkbox" x-model="enabled" :value="attr.id" class="w-4 h-4 text-orange-600 bg-slate-100 border-slate-300 rounded focus:ring-orange-500 dark:focus:ring-orange-600 dark:ring-offset-slate-800 dark:bg-slate-700 dark:border-slate-600">
                                <span class="text-sm font-bold text-slate-700 dark:text-slate-200" x-text="attr.name"></span>
                            </label>

                            <div x-show="isEnabled(attr.id)" class="px-4 pb-4 flex flex-wrap gap-2 animate-in zoom-in-95 duration-200">
                                <template x-for="value in attr.values" :key="value.id">
                                    <label class="cursor-pointer group">
                                        <input type="checkbox"
                                            :name="value.color_code ? 'colors[]' : 'choice_options_' + attr.id + '[]'"
                                            :value="value.color_code || value.value"
                                            x-model="selected[attr.id]"
                                            class="sr-only peer">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border text-[11px] font-bold transition-all peer-checked:bg-orange-500 peer-checked:text-white peer-checked:border-orange-500 dark:bg-slate-900 dark:border-slate-700 dark:text-slate-300 dark:peer-checked:bg-orange-500 dark:peer-checked:text-white">
                                            <template x-if="value.color_code">
                                                <span class="w-3.5 h-3.5 rounded-full ring-1 ring-slate-200" :style="'background: ' + value.color_code"></span>
                                            </template>
                                            <span x-text="value.value"></span>
                                        </span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Combinations Table -->
            <template x-if="combinations.length">
                <div class="animate-in fade-in slide-in-from-top-4 duration-500">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-3">2. Manage Combinations (<span x-text="combinations.length"></span>)</label>
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-sm overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left min-w-[900px]">
                                <thead>
                                    <tr class="text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/50">
                                        <th class="px-4 py-3 font-semibold uppercase text-[10px] tracking-wider">Variant</th>
                                        <th class="px-4 py-3 font-semibold uppercase text-[10px] tracking-wider w-32">Price</th>
                                        <th class="px-4 py-3 font-semibold uppercase text-[10px] tracking-wider w-32">Selling Price</th>
                                        <th class="px-4 py-3 font-semibold uppercase text-[10px] tracking-wider w-32">Buying Price</th>
                                        <th class="px-4 py-3 font-semibold uppercase text-[10px] tracking-wider w-24">Stock</th>
                                        <th class="px-4 py-3 font-semibold uppercase text-[10px] tracking-wider">Image</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                                    <template x-for="combo in combinations" :key="combo.key">
                                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                            <td class="px-4 py-3">
                                                <span class="font-bold text-slate-800 dark:text-white" x-text="combo.variant"></span>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="relative">
                                                    <span class="absolute left-2.5 top-1.5 text-slate-400 text-xs font-semibold">৳</span>
                                                    <input type="number" :name="'price_' + combo.key" :value="combo.data.price" step="1" min="0"
                                                        class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg pl-5 pr-2 py-1.5 text-xs focus:ring-1 focus:ring-orange-500 outline-none dark:text-white font-medium">
                                                </div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="relative">
                                                    <span class="absolute left-2.5 top-1.5 text-slate-400 text-xs font-semibold">৳</span>
                                                    <input type="number" :name="'sale_price_' + combo.key" :value="combo.data.sale_price" step="1" min="0"
                                                        class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg pl-5 pr-2 py-1.5 text-xs focus:ring-1 focus:ring-orange-500 outline-none dark:text-white font-medium">
                                                </div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="relative">
                                                    <span class="absolute left-2.5 top-1.5 text-slate-400 text-xs font-semibold">৳</span>
                                                    <input type="number" :name="'buying_price_' + combo.key" :value="combo.data.buying_price || 0" step="1" min="0"
                                                        class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg pl-5 pr-2 py-1.5 text-xs focus:ring-1 focus:ring-orange-500 outline-none dark:text-white font-medium" placeholder="0.00">
                                                </div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <input type="number" :name="'qty_' + combo.key" :value="combo.data.qty" min="0"
                                                    class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-1.5 text-xs focus:ring-1 focus:ring-orange-500 outline-none dark:text-white font-bold">
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex items-center gap-3">
                                                    <div class="relative group h-9 w-9 shrink-0">
                                                        <input type="file" :name="'img_' + combo.key" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                                                        <div class="h-9 w-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-900 flex items-center justify-center overflow-hidden">
                                                            <img :src="combo.data.image || ''" class="variant-img-preview h-full w-full object-cover" :class="combo.data.image ? '' : 'hidden'">
                                                            <svg class="variant-img-placeholder w-4 h-4 text-slate-400" :class="combo.data.image ? 'hidden' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                                        </div>
                                                    </div>
                                                    <div class="min-w-0">
                                                        <span class="variant-img-name block text-[10px] text-slate-500 dark:text-slate-400 truncate max-w-[120px]" x-text="combo.data.image ? 'Uploaded' : 'No image'"></span>
                                                        <span class="text-[10px] text-slate-400 italic">Upload photo (800x800)</span>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </template>
</div>
