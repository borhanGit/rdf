{{--
    Visual reuse of the Quick Sell product grid (§14.1).
    NOT used by the Quick Sell view (which keeps its own inline grid, frozen);
    used by the Purchase product picker. Expected Alpine scope methods:
    filteredProducts, handleProductClick, formatPrice, getStockClass, getStockLabel.
--}}
<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-3.5">
    <template x-for="product in filteredProducts" :key="product.id">
        <div @click="handleProductClick(product)"
            class="relative group bg-white dark:bg-slate-800/80 border border-slate-100 dark:border-slate-700/50 rounded-2xl overflow-hidden cursor-pointer hover:border-orange-300 dark:hover:border-orange-500/50"
            :title="product.name">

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
                <div class="absolute inset-0 bg-gradient-to-t from-orange-700/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
            </div>

            <div class="p-3">
                <p class="text-[13px] font-semibold text-slate-800 dark:text-slate-100 truncate leading-tight" x-text="product.name"></p>
                <div class="flex items-baseline gap-1 mt-1">
                    <span class="text-sm font-bold text-orange-600 dark:text-orange-400" x-text="product.variant_product ? 'From ' + formatPrice(product.effective_price) : formatPrice(product.effective_price)"></span>
                </div>

                <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                    <template x-if="product.variant_product">
                        <span class="inline-flex items-center text-[9px] font-bold px-1.5 py-[2px] rounded-md bg-orange-50 text-orange-600 dark:bg-orange-900/30 dark:text-orange-400">
                            <span x-text="product.variations.length"></span>
                            <span class="ml-0.5">variants</span>
                        </span>
                    </template>
                    <template x-if="!product.variant_product">
                        <span :class="getStockClass(product)">
                            <span x-text="getStockLabel(product)"></span>
                        </span>
                    </template>
                </div>
            </div>
        </div>
    </template>
</div>

<template x-if="filteredProducts.length === 0">
    <div class="text-center py-24">
        <div class="w-20 h-20 mx-auto mb-5 rounded-3xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center">
            <svg class="w-10 h-10 text-slate-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-14L4 7m8 4v10M4 7v10l8 4"/></svg>
        </div>
        <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">No products found</p>
        <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">Try a different search or category</p>
    </div>
</template>