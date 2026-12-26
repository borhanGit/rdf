<div x-data="mediaPickerModal()" x-init="init()" @keydown.escape.window="close()"
    x-show="open" x-cloak
    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 backdrop-blur-xs p-3 sm:p-6"
    role="dialog" aria-modal="true" aria-labelledby="media-picker-title">
    <div @click.stop class="bg-white dark:bg-[#1C2434] border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden">

        {{-- Header + Tabs --}}
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-b border-slate-100 dark:border-slate-700/60">
            <div class="flex items-center gap-4">
                <h3 id="media-picker-title" class="text-lg font-bold text-slate-800 dark:text-white">Media Manager</h3>
                <div class="inline-flex rounded-xl bg-slate-100 dark:bg-slate-800 p-1">
                    <button type="button" @click="tab = 'library'"
                        :class="tab === 'library' ? 'bg-white dark:bg-[#1C2434] text-orange-600 dark:text-orange-400 shadow-xs' : 'text-slate-600 dark:text-slate-400'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition">
                        Media Library
                    </button>
                    <button type="button" @click="tab = 'upload'"
                        :class="tab === 'upload' ? 'bg-white dark:bg-[#1C2434] text-orange-600 dark:text-orange-400 shadow-xs' : 'text-slate-600 dark:text-slate-400'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition">
                        Upload New
                    </button>
                </div>
            </div>
            <button type="button" @click="close()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Tab 1: Media Library --}}
        <div x-show="tab === 'library'" class="flex-1 flex flex-col min-h-0">
            <div class="px-6 py-3 border-b border-slate-100 dark:border-slate-700/50 flex flex-wrap items-center justify-between gap-3 bg-slate-50/60 dark:bg-slate-800/30">
                <div class="relative flex-1 min-w-[220px] max-w-md">
                    <span class="absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text" x-model="search" @input.debounce.300ms="fetchMedia(1, false)"
                        placeholder="Search by filename..."
                        class="w-full pl-9 pr-4 py-2 text-sm bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 dark:text-slate-200">
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    <span x-text="total"></span> image(s)
                    <span x-show="multiple" class="ml-2 font-semibold text-orange-600 dark:text-orange-400">• Multi-select enabled</span>
                </p>
            </div>

            <div class="flex-1 overflow-y-auto p-6 custom-scrollbar">
                <div x-show="loading && items.length === 0" class="py-16 text-center text-sm text-slate-400">
                    Loading media library...
                </div>

                <div x-show="!loading && items.length === 0" class="py-16 text-center text-sm text-slate-400">
                    No images found. Try uploading a new image in the "Upload New" tab.
                </div>

                <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3" x-show="items.length > 0">
                    <template x-for="item in items" :key="item.id">
                        <button type="button" @click="toggleSelect(item)"
                            :class="isSelected(item.id) ? 'ring-2 ring-orange-500 border-orange-500' : 'border-slate-200 dark:border-slate-700 hover:border-orange-300'"
                            class="group relative rounded-xl border bg-slate-50 dark:bg-slate-800 overflow-hidden text-left transition focus:outline-none">
                            <div class="aspect-square bg-slate-100 dark:bg-slate-900 overflow-hidden">
                                <img :src="item.thumb_url" :alt="item.file_name" loading="lazy"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">
                            </div>
                            <div class="p-2">
                                <p class="text-[11px] font-medium text-slate-700 dark:text-slate-200 truncate" x-text="item.file_name"></p>
                                <p class="text-[10px] text-slate-400 truncate" x-text="item.human_size + ' • ' + item.source_label"></p>
                            </div>
                            <span x-show="isSelected(item.id)"
                                class="absolute top-2 right-2 w-6 h-6 rounded-full bg-orange-500 text-white flex items-center justify-center shadow">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </span>
                        </button>
                    </template>
                </div>

                <div x-show="hasMore" class="mt-6 text-center">
                    <button type="button" @click="fetchMedia(page + 1, true)" :disabled="loading"
                        class="px-5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 disabled:opacity-50 transition">
                        <span x-text="loading ? 'Loading...' : 'Load More'"></span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Tab 2: Upload New --}}
        <div x-show="tab === 'upload'" class="flex-1 overflow-y-auto p-6">
            <label class="block border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-2xl p-12 text-center cursor-pointer hover:border-orange-500 hover:bg-orange-50/30 dark:hover:bg-orange-900/10 transition">
                <input type="file" multiple accept="image/jpeg,image/png,image/webp,image/svg+xml,image/gif" class="hidden" @change="handleUpload($event)">
                <div class="w-12 h-12 rounded-xl bg-orange-50 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                </div>
                <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Click to upload image(s) to Central Media Library</p>
                <p class="text-xs text-slate-400 mt-1">JPG, PNG, WEBP, SVG, GIF up to 5MB each. Auto-generates WebP thumbnails.</p>
            </label>

            <div x-show="uploading" class="mt-4 text-center text-sm font-semibold text-orange-600">
                Uploading and optimizing images...
            </div>
            <p x-show="uploadError" x-text="uploadError" class="mt-4 text-center text-xs font-semibold text-red-500"></p>
        </div>

        {{-- Footer --}}
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-t border-slate-100 dark:border-slate-700/60 bg-slate-50/60 dark:bg-slate-800/30">
            <p class="text-xs text-slate-500 dark:text-slate-400">
                <span x-show="selected.length === 0">Select an image to reuse without duplicating files.</span>
                <span x-show="selected.length > 0" class="font-semibold text-slate-700 dark:text-slate-200" x-text="selected.length + ' image(s) selected'"></span>
            </p>
            <div class="flex items-center gap-3">
                <button type="button" @click="close()" class="px-4 py-2 text-sm font-semibold text-slate-500 hover:text-slate-700 dark:text-slate-400">Cancel</button>
                <button type="button" @click="confirm()" :disabled="selected.length === 0"
                    class="px-5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold shadow-lg shadow-orange-500/20 disabled:opacity-40 transition">
                    Use Selected
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function mediaPickerModal() {
        return {
            open: false,
            tab: 'library',
            multiple: false,
            onSelect: null,
            items: [],
            selected: [],
            search: '',
            page: 1,
            total: 0,
            hasMore: false,
            loading: false,
            uploading: false,
            uploadError: '',

            init() {
                window.openMediaPicker = (options = {}) => {
                    this.multiple = !!options.multiple;
                    this.onSelect = typeof options.onSelect === 'function' ? options.onSelect : null;
                    this.selected = [];
                    this.tab = 'library';
                    this.uploadError = '';
                    this.open = true;
                    this.fetchMedia(1, false);
                };
            },

            close() {
                this.open = false;
            },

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
                } catch (e) {
                    console.error(e);
                } finally {
                    this.loading = false;
                }
            },

            isSelected(id) {
                return this.selected.some(item => item.id === id);
            },

            toggleSelect(item) {
                if (!this.multiple) {
                    this.selected = [item];
                    return;
                }
                if (this.isSelected(item.id)) {
                    this.selected = this.selected.filter(i => i.id !== item.id);
                } else {
                    this.selected.push(item);
                }
            },

            async handleUpload(event) {
                const files = Array.from(event.target.files || []);
                if (!files.length) return;

                this.uploading = true;
                this.uploadError = '';
                const formData = new FormData();
                files.forEach(file => formData.append('files[]', file));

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
                        this.uploadError = json.message || 'Upload failed.';
                        return;
                    }
                    const uploaded = json.data || [];
                    this.items = [...uploaded, ...this.items];
                    this.total += uploaded.length;
                    this.selected = this.multiple ? uploaded : uploaded.slice(0, 1);
                    this.tab = 'library';
                } catch (e) {
                    this.uploadError = 'Network error while uploading.';
                } finally {
                    this.uploading = false;
                    event.target.value = '';
                }
            },

            confirm() {
                if (this.onSelect && this.selected.length > 0) {
                    this.onSelect(this.multiple ? this.selected : this.selected[0]);
                }
                this.close();
            }
        };
    }
</script>
