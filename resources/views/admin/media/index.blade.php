@extends('layouts.admin')

@section('admin-content')
<div x-data="mediaGalleryPage()" x-init="fetchMedia(1, false)" class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-white tracking-tight">Media Gallery</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Centralized media hub. Upload once and reuse across logos, banners, categories, and products.</p>
        </div>

        @canany(['create_products', 'edit_products', 'update_settings'])
        <label class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold shadow-lg shadow-orange-500/20 cursor-pointer transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            <span x-text="uploading ? 'Uploading...' : 'Upload Media'"></span>
            <input type="file" multiple accept="image/jpeg,image/png,image/webp,image/svg+xml,image/gif" class="hidden" @change="handleUpload($event)" :disabled="uploading">
        </label>
        @endcanany
    </div>

    {{-- Search & Stats --}}
    <div class="bg-white dark:bg-[#1C2434] rounded-2xl border border-slate-100 dark:border-slate-700/50 p-4 flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <div class="relative flex-1 min-w-[220px] max-w-md">
            <span class="absolute inset-y-0 left-3 flex items-center text-slate-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </span>
            <input type="text" x-model="search" @input.debounce.300ms="fetchMedia(1, false)"
                placeholder="Search by filename..."
                class="w-full pl-9 pr-4 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 dark:text-slate-200">
        </div>
        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">
            Showing <span x-text="items.length"></span> of <span x-text="total"></span> file(s)
        </p>
    </div>

    <p x-show="statusMessage" x-text="statusMessage" class="text-sm font-semibold text-emerald-600 dark:text-emerald-400"></p>
    <p x-show="errorMessage" x-text="errorMessage" class="text-sm font-semibold text-red-500"></p>

    {{-- Grid --}}
    <div class="bg-white dark:bg-[#1C2434] rounded-2xl border border-slate-100 dark:border-slate-700/50 p-6 shadow-sm">
        <div x-show="loading && items.length === 0" class="py-16 text-center text-sm text-slate-400">
            Loading media files...
        </div>

        <div x-show="!loading && items.length === 0" class="py-16 text-center text-sm text-slate-400">
            No media files found.
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4" x-show="items.length > 0">
            <template x-for="item in items" :key="item.id">
                <div class="group rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 overflow-hidden flex flex-col">
                    <div class="aspect-square bg-slate-100 dark:bg-slate-900 overflow-hidden relative">
                        <img :src="item.thumb_url" :alt="item.file_name" loading="lazy"
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">
                        <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[10px] font-bold bg-black/60 text-white" x-text="item.source_label"></span>
                    </div>
                    <div class="p-3 flex-1 flex flex-col justify-between gap-2">
                        <div>
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 truncate" :title="item.file_name" x-text="item.file_name"></p>
                            <p class="text-[11px] text-slate-400 mt-0.5" x-text="item.human_size + ' • ' + item.created_at"></p>
                        </div>
                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/70 dark:border-slate-700">
                            <button type="button" @click="copyUrl(item.url)"
                                class="text-[11px] font-semibold text-orange-600 hover:underline">
                                Copy URL
                            </button>
                            @canany(['delete_products', 'update_settings'])
                            <button type="button" @click="requestDelete(item, false)"
                                class="text-[11px] font-semibold text-red-500 hover:text-red-600 hover:underline">
                                Delete
                            </button>
                            @endcanany
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <div x-show="hasMore" class="mt-6 text-center">
            <button type="button" @click="fetchMedia(page + 1, true)" :disabled="loading"
                class="px-6 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 disabled:opacity-50 transition">
                <span x-text="loading ? 'Loading...' : 'Load More'"></span>
            </button>
        </div>
    </div>

    {{-- Safe Delete Warning Modal --}}
    <div x-show="deleteWarning.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
        <div @click.stop class="bg-white dark:bg-[#1C2434] border border-slate-200 dark:border-slate-700 rounded-2xl max-w-md w-full p-6 shadow-2xl">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/30 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">Media File In Use</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        <strong x-text="deleteWarning.item?.file_name"></strong> is currently referenced in:
                    </p>
                    <ul class="mt-2 space-y-1 text-xs font-semibold text-amber-700 dark:text-amber-300 list-disc list-inside">
                        <template x-for="usage in deleteWarning.usages" :key="usage">
                            <li x-text="usage"></li>
                        </template>
                    </ul>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">
                        Deleting it will clear those image references. Are you sure you want to delete anyway?
                    </p>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" @click="deleteWarning.open = false"
                    class="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-700 dark:text-slate-400">
                    Cancel
                </button>
                <button type="button" @click="requestDelete(deleteWarning.item, true)"
                    class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition">
                    Delete Anyway
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function mediaGalleryPage() {
        return {
            items: [],
            search: '',
            page: 1,
            total: 0,
            hasMore: false,
            loading: false,
            uploading: false,
            statusMessage: '',
            errorMessage: '',
            deleteWarning: { open: false, item: null, usages: [] },

            async fetchMedia(page = 1, append = false) {
                this.loading = true;
                try {
                    const url = `{{ route('admin.media.browse') }}?page=${page}&q=${encodeURIComponent(this.search.trim())}`;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const json = await res.json();
                    this.items = append ? [...this.items, ...(json.data || [])] : (json.data || []);
                    this.page = json.current_page || 1;
                    this.total = json.total || 0;
                    this.hasMore = !!json.has_more;
                } finally {
                    this.loading = false;
                }
            },

            async handleUpload(event) {
                const files = Array.from(event.target.files || []);
                if (!files.length) return;
                this.uploading = true;
                this.statusMessage = '';
                this.errorMessage = '';

                const formData = new FormData();
                files.forEach(f => formData.append('files[]', f));

                try {
                    const res = await fetch('{{ route('admin.media.upload') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.errorMessage = json.message || 'Upload failed.';
                        return;
                    }
                    this.items = [...(json.data || []), ...this.items];
                    this.total += (json.data || []).length;
                    this.statusMessage = json.message || 'Uploaded.';
                } finally {
                    this.uploading = false;
                    event.target.value = '';
                }
            },

            copyUrl(url) {
                navigator.clipboard?.writeText(url);
                this.statusMessage = 'Image URL copied to clipboard.';
            },

            async requestDelete(item, force = false) {
                if (!force && !confirm(`Delete "${item.file_name}"?`)) return;
                this.statusMessage = '';
                this.errorMessage = '';

                const url = `/admin/media/${item.id}` + (force ? '?force=1' : '');
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json',
                    },
                });
                const json = await res.json();

                if (res.status === 409 && json.requires_confirmation) {
                    this.deleteWarning = { open: true, item, usages: json.usages || [] };
                    return;
                }

                if (!res.ok) {
                    this.errorMessage = json.message || 'Could not delete media.';
                    return;
                }

                this.deleteWarning.open = false;
                this.items = this.items.filter(i => i.id !== item.id);
                this.total = Math.max(0, this.total - 1);
                this.statusMessage = json.message || 'Media deleted.';
            }
        };
    }
</script>
@endsection
