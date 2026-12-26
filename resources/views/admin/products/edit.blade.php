@extends('layouts.admin')

@section('admin-content')
<div x-data="productFormTabs()" x-init="init()" class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight dark:text-white">Edit Product</h2>
            <p class="text-sm text-slate-500 mt-1">Update your product information and inventory</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('product.show', $product->slug) }}" target="_blank" class="text-sm font-bold text-orange-600 hover:text-orange-700 dark:text-orange-400 flex items-center gap-1.5 bg-orange-50 dark:bg-orange-900/20 px-4 py-2 rounded-xl transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                View Store
            </a>
            <a href="{{ route('admin.products.index') }}" class="text-sm font-bold text-slate-500 hover:text-slate-700 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 px-4 py-2 rounded-xl transition-all">Back to List</a>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row gap-6">
        <!-- Sidebar Navigation -->
        <div class="w-full lg:w-64 flex-shrink-0">
            <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden sticky top-6">
                <nav class="flex flex-col p-2">
                    <button @click="activeTab = 'general'" :class="activeTab === 'general' ? 'bg-orange-50 text-orange-600 dark:bg-orange-900/20 dark:text-orange-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-bold transition-all text-left relative">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path></svg>
                        General Info
                        <template x-if="hasErrorsInTab('general')">
                            <span class="absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full animate-pulse"></span>
                        </template>
                    </button>
                    <button @click="activeTab = 'media'" :class="activeTab === 'media' ? 'bg-orange-50 text-orange-600 dark:bg-orange-900/20 dark:text-orange-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-bold transition-all text-left relative">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        Files & Media
                    </button>
                    <button @click="activeTab = 'pricing'" :class="activeTab === 'pricing' ? 'bg-orange-50 text-orange-600 dark:bg-orange-900/20 dark:text-orange-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-bold transition-all text-left relative">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Price & Stock
                    </button>
                    <button @click="activeTab = 'variations'" :class="activeTab === 'variations' ? 'bg-orange-50 text-orange-600 dark:bg-orange-900/20 dark:text-orange-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-bold transition-all text-left relative">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 4a2 2 0 114 0v1a2 2 0 11-4 0V4zM4 11a2 2 0 114 0v1a2 2 0 11-4 0v-1zM11 11a2 2 0 114 0v1a2 2 0 11-4 0v-1zM18 11a2 2 0 114 0v1a2 2 0 11-4 0v-1zM4 18a2 2 0 114 0v1a2 2 0 11-4 0v-1zM11 18a2 2 0 114 0v1a2 2 0 11-4 0v-1zM18 18a2 2 0 114 0v1a2 2 0 11-4 0v-1z"></path></svg>
                        Variations
                    </button>
                </nav>
            </div>
        </div>

        <!-- Main Form Content -->
        <div class="flex-grow">
            <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" id="productForm" x-ref="productForm" x-data="variationsForm({{ $attributes->toJson() }}, {{ $existingVariationsJson }}, {{ $variationPresetJson ?? 'null' }})" novalidate @submit.prevent="handleSubmit($event)">

                @csrf
                @method('PUT')

                <!-- General Info Tab -->
                <div x-show="activeTab === 'general'" x-cloak class="space-y-6">
                    @if ($errors->any())
                    <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800/50 rounded-2xl p-4">
                        <div class="flex items-center gap-2 mb-2">
                            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <p class="text-sm font-bold text-red-700 dark:text-red-400">Please fix the following errors:</p>
                        </div>
                        <ul class="list-disc list-inside text-xs text-red-600 dark:text-red-300 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif
                    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-6">
                        <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-6 flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </span>
                            Basic Information
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 dark:text-slate-400">Product Name <span class="text-red-500">*</span></label>
                                <input type="text" name="name" value="{{ old('name', $product->name) }}" required data-tab="general"
                                    class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200 @error('name') ring-2 ring-red-500 @enderror" placeholder="Enter product name">
                                @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 dark:text-slate-400">SKU</label>
                                <div class="w-full bg-neutral-100 dark:bg-slate-700 border-none rounded-xl px-4 py-3 text-sm text-neutral-500 dark:text-slate-400 italic">
                                    {{ $product->sku ?: 'Auto-generated at creation' }}
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 dark:text-slate-400">Category <span class="text-red-500">*</span></label>
                                <select name="category_id" required data-tab="general"
                                    class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200 @error('category_id') ring-2 ring-red-500 @enderror">
                                    <option value="">Select category</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                @error('category_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 dark:text-slate-400">Short Description</label>
                                <textarea name="short_description" rows="2" class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200" placeholder="Brief overview for search results">{{ old('short_description', $product->short_description) }}</textarea>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 dark:text-slate-400">Full Description</label>
                                <textarea name="description" rows="5" class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200" placeholder="Detailed product specifications">{{ old('description', $product->description) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Media Tab -->
                <div x-show="activeTab === 'media'" x-cloak class="space-y-6">
                    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-6">
                        <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-2 flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            </span>
                            Product Gallery
                        </h3>
                        <p class="text-xs text-slate-500 mb-6">The first image will be used as the main product thumbnail.</p>

                        @if ($product->galleryMedia()->isNotEmpty())
                            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4 mb-6">
                                @foreach ($product->galleryMedia() as $media)
                                    <div class="relative group aspect-square rounded-2xl overflow-hidden ring-1 ring-slate-200 dark:ring-slate-700">
                                        <img src="{{ $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl() }}" alt="" class="w-full h-full object-cover">
                                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                            <button type="button" onclick="if(confirm('Delete image?')) document.getElementById('delete-media-{{ $media->id }}').submit()" class="w-8 h-8 rounded-full bg-red-500 text-white flex items-center justify-center hover:bg-red-600 transition-colors">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </div>
                                        @if($loop->first)
                                            <span class="absolute top-2 left-2 px-2 py-0.5 bg-blue-600 text-[8px] font-bold text-white uppercase tracking-wider rounded-full">Cover</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div x-data="{ picked: [] }">
                            <button type="button"
                                @click="window.openMediaPicker({ multiple: true, onSelect: (items) => { items.forEach(i => { if (!picked.some(p => p.id === i.id)) picked.push(i); }); } })"
                                class="w-full relative group block border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-2xl p-10 text-center cursor-pointer hover:border-orange-500 hover:bg-orange-50/30 dark:hover:bg-orange-900/10 transition-all">
                                <div class="space-y-2">
                                    <div class="w-12 h-12 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 flex items-center justify-center mx-auto group-hover:bg-orange-100 dark:group-hover:bg-orange-900/50 group-hover:text-orange-600 transition-all">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    </div>
                                    <p class="text-sm font-bold text-slate-700 dark:text-slate-300">Select from Media</p>
                                    <p class="text-xs text-slate-400">Browse existing images or upload new ones (PNG, JPG, WEBP up to 5MB)</p>
                                    <p class="text-[11px] text-orange-500 font-medium">Recommended: 1000 x 1000 px (square)</p>
                                </div>
                            </button>
                            <template x-for="item in picked" :key="item.id">
                                <input type="hidden" name="reused_media_ids[]" :value="item.id">
                            </template>
                            <div class="w-full grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4 mt-6" x-show="picked.length > 0">
                                <template x-for="item in picked" :key="'prev-' + item.id">
                                    <div class="relative aspect-square rounded-2xl overflow-hidden ring-2 ring-orange-400 bg-slate-50 dark:bg-slate-800">
                                        <img :src="item.thumb_url" :alt="item.file_name" class="w-full h-full object-cover">
                                        <button type="button" @click="picked = picked.filter(p => p.id !== item.id)"
                                            class="absolute top-2 right-2 w-6 h-6 rounded-full bg-red-500 text-white text-xs font-bold flex items-center justify-center">&times;</button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <script>
                    function previewImages(event) {
                        const container = document.getElementById('gallery-preview-container');
                        const files = event.target.files;
                        container.innerHTML = '';
                        Array.from(files).forEach((file, index) => {
                            const reader = new FileReader();
                            reader.onload = (e) => {
                                const div = document.createElement('div');
                                div.className = 'relative group aspect-square rounded-2xl overflow-hidden ring-1 ring-slate-200 dark:ring-slate-700 bg-slate-50 dark:bg-slate-800';
                                div.innerHTML = `
                                    <img src="${e.target.result}" class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                        <button type="button" class="remove-preview w-8 h-8 rounded-full bg-red-500 text-white flex items-center justify-center hover:bg-red-600 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </div>
                                `;
                                container.appendChild(div);
                                div.querySelector('.remove-preview').addEventListener('click', () => div.remove());
                            };
                            reader.readAsDataURL(file);
                        });
                    }
                </script>

                <!-- Pricing Tab -->
                <div x-show="activeTab === 'pricing'" x-cloak class="space-y-6">
                    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-6">
                        <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-6 flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </span>
                            Inventory & Pricing
                        </h3>

                        <div x-show="isVariant" class="mb-6 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-xl flex gap-3 border border-blue-100 dark:border-blue-800/50">
                            <svg class="w-5 h-5 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <p class="text-xs text-blue-700 dark:text-blue-300">This is a <strong>variant product</strong>. Base pricing and stock are disabled; please configure them in the Variations tab.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 dark:text-slate-400">Regular Price <span x-show="!isVariant" class="text-red-500">*</span></label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-base font-semibold">৳</span>
                                    <input type="number" name="price" value="{{ old('price', $product->price) }}" min="1" step="1" data-tab="pricing" :required="!isVariant"
                                        class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl pl-8 pr-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 dark:text-slate-400">Selling Price</label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-base font-semibold">৳</span>
                                    <input type="number" name="sale_price" value="{{ old('sale_price', $product->sale_price) }}" min="0" step="1"
                                        class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl pl-8 pr-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200" placeholder="Leave empty for regular price">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 dark:text-slate-400">Buying Price <span x-show="!isVariant" class="text-red-500">*</span></label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-base font-semibold">৳</span>
                                    <input type="number" name="buying_price" value="{{ old('buying_price', $product->buying_price) }}" min="1" step="1" data-tab="pricing" :required="!isVariant"
                                        class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl pl-8 pr-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                </div>
                            </div>
                            <div x-data="{ unitType: '{{ old('unit_type', $product->unit_type) }}' }">
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 dark:text-slate-400">Unit Type</label>
                                <select name="unit_type" x-model="unitType"
                                    class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                    <option value="count" {{ old('unit_type', $product->unit_type) === 'count' ? 'selected' : '' }}>Count (pcs)</option>
                                    <option value="weight" {{ old('unit_type', $product->unit_type) === 'weight' ? 'selected' : '' }}>Weight (kg)</option>
                                    <option value="volume" {{ old('unit_type', $product->unit_type) === 'volume' ? 'selected' : '' }}>Volume (ltr)</option>
                                </select>
                                <input type="hidden" name="unit"
                                    :value="unitType === 'weight' ? 'kg' : (unitType === 'volume' ? 'ltr' : 'pcs')">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 dark:text-slate-400">Current Stock</label>
                                <input type="number" name="stock_qty" value="{{ old('stock_qty', $product->stock_qty) }}" min="0" step="0.001" :disabled="isVariant"
                                    class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200 disabled:opacity-50">
                            </div>
                        </div>

                        <div class="mt-8 flex flex-col md:flex-row gap-6 md:items-center p-4 bg-slate-50 dark:bg-slate-800/50 rounded-xl">
                            <label class="flex items-center gap-3 cursor-pointer group">
                                <div class="relative">
                                    <input type="checkbox" name="track_stock" value="1" {{ $product->track_stock ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-10 h-5 bg-slate-200 dark:bg-slate-700 rounded-full peer peer-checked:bg-orange-500 transition-all"></div>
                                    <div class="absolute left-1 top-1 w-3 h-3 bg-white rounded-full peer-checked:left-6 transition-all"></div>
                                </div>
                                <span class="text-sm font-bold text-slate-700 dark:text-slate-300">Track Inventory Levels</span>
                            </label>

                            <div class="flex items-center gap-3">
                                <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Low Stock Warning at:</label>
                                <input type="number" name="low_stock_threshold" value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}" min="0" step="0.001"
                                    class="w-20 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-2 py-1 text-sm text-center">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Variations Tab -->
                <div x-show="activeTab === 'variations'" x-cloak class="space-y-6">
                    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-6">
                        @include('admin.products.partials.variations')
                    </div>
                </div>

                <!-- Global Actions -->
                <div class="mt-8 bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-6 flex flex-col md:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" {{ $product->is_active ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500"></div>
                            <span class="ml-3 text-sm font-bold text-slate-700 dark:text-slate-300">Published</span>
                        </label>
                    </div>
                    <div class="flex items-center gap-3">
                        <button type="submit" class="bg-orange-500 text-white px-10 py-3 rounded-xl text-sm font-bold hover:bg-orange-600 shadow-lg shadow-orange-500/20 transition-all">
                            Save Changes
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@if ($product->galleryMedia()->isNotEmpty())
    @foreach ($product->galleryMedia() as $media)
        <form id="delete-media-{{ $media->id }}" method="POST" action="{{ route('admin.products.media.delete', [$product, $media->id]) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endif

<script>
function productFormTabs() {
    return {
        activeTab: 'general',
        errorFields: {},

        init() {
            @if ($errors->any())
                this.activeTab = 'general';
                this.markServerErrors();
            @endif
        },

        markServerErrors() {
            @foreach ($errors->getBag('default') as $key => $messages)
                @if(count($messages))
                    this.errorFields['{{ $key }}'] = true;
                @endif
            @endforeach
        },

        hasErrorsInTab(tab) {
            const tabFields = {
                'general': ['name', 'category_id'],
                'media': [],
                'pricing': ['price', 'buying_price'],
                'variations': []
            };
            return (tabFields[tab] || []).some(f => this.errorFields[f]);
        },

        handleSubmit(event) {
            const form = event.target;
            const tabs = ['general', 'media', 'pricing', 'variations'];
            const fieldTabMap = {};

            form.querySelectorAll('[required]').forEach(field => {
                const explicitTab = field.getAttribute('data-tab');
                if (explicitTab) {
                    fieldTabMap[field.name] = explicitTab;
                } else {
                    for (const t of tabs) {
                        const panel = form.querySelector('[x-show="activeTab === \'' + t + '\'"]');
                        if (panel && panel.contains(field)) {
                            fieldTabMap[field.name] = t;
                            break;
                        }
                    }
                }
            });

            const savedTab = this.activeTab;
            tabs.forEach(t => this.activeTab = t);
            this.$nextTick(() => {
                form.offsetHeight;

                if (!form.checkValidity()) {
                    const first = form.querySelector(':invalid');
                    if (first && first.name) {
                        const targetTab = fieldTabMap[first.name] || savedTab;
                        this.activeTab = targetTab;

                        this.$nextTick(() => {
                            first.focus();
                            first.classList.add('ring-2', 'ring-red-500');
                            first.addEventListener('input', () => {
                                first.classList.remove('ring-2', 'ring-red-500');
                            }, { once: true });
                        });
                    }
                    form.reportValidity();
                    return;
                }

                this.activeTab = savedTab;
                form.submit();
            });
        }
    };
}
</script>
@endsection
