@extends('layouts.admin')

@section('admin-content')
<div class="max-w-2xl mx-auto">
    <div class="mb-8">
        <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            Back to Categories
        </a>
        <h1 class="text-2xl font-bold text-slate-800 dark:text-white mt-2">{{ isset($category) ? 'Edit Category' : 'New Category' }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ isset($category) ? 'Update category details.' : 'Create a new product category.' }}</p>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">

        {{-- Category Header --}}
        <div class="bg-gradient-to-r from-slate-700 to-slate-800 px-8 py-6 flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-white/10 backdrop-blur-sm flex items-center justify-center">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-white">{{ isset($category) ? 'Edit Category' : 'New Category' }}</h2>
                <p class="text-sm text-slate-300">Fill in the details below</p>
            </div>
        </div>

        <form method="POST" action="{{ isset($category) ? route('admin.categories.update', $category) : route('admin.categories.store') }}" enctype="multipart/form-data" class="p-8 space-y-5">
            @csrf
            @if (isset($category)) @method('PUT') @endif

            <div>
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $category->name ?? '') }}" required
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                @error('name')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Parent Category <span class="text-slate-400 dark:text-slate-500 font-normal">(optional — leave empty for main category)</span></label>
                <select name="parent_id"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                    <option value="">None (Main Category)</option>
                    @foreach ($parentCategories ?? [] as $parent)
                        <option value="{{ $parent->id }}" {{ (string) old('parent_id', $category->parent_id ?? '') === (string) $parent->id ? 'selected' : '' }}>
                            {{ $parent->name }}
                        </option>
                    @endforeach
                </select>
                @error('parent_id')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Code <span class="text-slate-400 dark:text-slate-500 font-normal">(3 letters, for SKU prefix)</span></label>
                <input type="text" name="code" value="{{ old('code', $category->code ?? '') }}" maxlength="10"
                    placeholder="e.g. BAK (auto-generated from name if empty)"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 uppercase">
                @error('code')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div x-data="{ mediaId: '{{ old('media_id', $category->media_id ?? '') }}', preview: '' }">
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Image <span class="text-slate-400 dark:text-slate-500 font-normal">(optional)</span></label>
                <input type="hidden" name="media_id" :value="mediaId">
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button"
                        @click="window.openMediaPicker({ onSelect: (item) => { mediaId = item.id; preview = item.thumb_url; } })"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-orange-300 dark:border-orange-700 bg-orange-50/50 dark:bg-orange-900/10 text-xs font-bold text-orange-600 dark:text-orange-400 hover:bg-orange-100/70 dark:hover:bg-orange-900/25 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Select from Media
                    </button>
                    <p class="text-[11px] text-orange-500 font-medium">Recommended: 800 x 600 px (landscape)</p>
                </div>
                @error('image')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
                <template x-if="preview">
                    <div class="mt-3 flex items-center gap-3">
                        <img :src="preview" alt="" class="w-16 h-16 rounded-xl object-cover border border-orange-300">
                        <p class="text-xs text-orange-600 font-medium">Selected from Media Library.</p>
                    </div>
                </template>
                @if (! empty($category?->image))
                    <div class="mt-3 flex items-center gap-3" x-show="!preview">
                        <img src="{{ $category->image_thumb }}" alt="" class="w-16 h-16 rounded-xl object-cover border border-neutral-200 dark:border-slate-700">
                        <p class="text-xs text-neutral-500 dark:text-slate-400">Current image.</p>
                    </div>
                @endif
            </div>

            <label class="flex items-center gap-2 text-sm cursor-pointer dark:text-slate-300">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" {{ (old('is_active', $category->is_active ?? true)) ? 'checked' : '' }} class="rounded border-neutral-300 dark:border-slate-600 dark:bg-slate-700">
                Active
            </label>

            <div class="grid grid-cols-2 gap-4">
                <label class="flex items-center gap-2 text-sm cursor-pointer dark:text-slate-300">
                    <input type="hidden" name="is_featured" value="0">
                    <input type="checkbox" name="is_featured" value="1" {{ (old('is_featured', $category->is_featured ?? false)) ? 'checked' : '' }} class="rounded border-neutral-300 dark:border-slate-600 dark:bg-slate-700">
                    Featured on Home
                </label>
                <label class="flex items-center gap-2 text-sm cursor-pointer dark:text-slate-300">
                    <input type="hidden" name="is_curated" value="0">
                    <input type="checkbox" name="is_curated" value="1" {{ (old('is_curated', $category->is_curated ?? false)) ? 'checked' : '' }} class="rounded border-neutral-300 dark:border-slate-600 dark:bg-slate-700">
                    Curated Section
                </label>
            </div>

            <hr class="border-slate-100 dark:border-slate-700/50">

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('admin.categories.index') }}" class="px-6 py-3 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700">Cancel</a>
                <button type="submit" class="px-8 py-3 text-sm font-bold text-white bg-orange-500 hover:bg-orange-600 rounded-xl shadow-lg shadow-orange-500/25 transition-all duration-200">
                    {{ isset($category) ? 'Update Category' : 'Create Category' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
