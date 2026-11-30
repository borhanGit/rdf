@extends('layouts.admin')

@section('admin-content')
<style>
.product-name {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: normal;
    word-break: break-word;
    max-width: 200px;
    line-height: 1.4;
}
</style>
<div class="space-y-6">
    {{-- Card --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">
        {{-- Card Header --}}
        <form id="sort_products" method="GET" action="{{ route('admin.products.index') }}" x-data="inlineSearch" data-results="#products-results" class="border-b border-slate-100 dark:border-slate-700/50">
            {{-- Top row: title + Add button --}}
            <div class="flex items-center justify-between px-6 pt-4 pb-2">
                <h5 class="text-sm font-bold text-slate-700 dark:text-slate-200">All Product
                    <span data-total-for class="ml-2 inline-block px-3 py-1 text-sm font-extrabold bg-orange-100 text-orange-600 rounded-full dark:bg-orange-900/30 dark:text-orange-400">{{ $products->total() }}</span>
                </h5>
                @can('create_products')
                <a href="{{ route('admin.products.create') }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-bold text-white bg-orange-500 rounded-lg hover:bg-orange-600 shadow-sm transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Add Product
                </a>
                @endcan
            </div>
            {{-- Controls row --}}
            <div class="flex flex-wrap items-center gap-3 px-6 py-3">

                {{-- Bulk Action --}}
                @can('delete_products')
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 dark:hover:bg-slate-700">
                        Bulk Action
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    <div x-show="open" @click.outside="open = false" x-cloak class="absolute left-0 mt-2 w-48 bg-white border border-slate-200 rounded-xl shadow-lg z-20 py-1 dark:bg-slate-800 dark:border-slate-700">
                        <button type="button" @click="open = false; bulkDelete()" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                            Delete selection
                        </button>
                    </div>
                </div>
                @endcan

                {{-- Sort By --}}
                <select name="sort" onchange="this.form.submit()" class="px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white text-slate-600 focus:ring-0 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                    <option value="">Sort by</option>
                    <option value="num_of_sale,desc" {{ request('sort') === 'num_of_sale,desc' ? 'selected' : '' }}>Num of Sale (High > Low)</option>
                    <option value="num_of_sale,asc" {{ request('sort') === 'num_of_sale,asc' ? 'selected' : '' }}>Num of Sale (Low > High)</option>
                    <option value="price,desc" {{ request('sort') === 'price,desc' ? 'selected' : '' }}>Base Price (High > Low)</option>
                    <option value="price,asc" {{ request('sort') === 'price,asc' ? 'selected' : '' }}>Base Price (Low > High)</option>
                </select>

                {{-- Status Filter --}}
                <select name="status" onchange="this.form.submit()" class="px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white text-slate-600 focus:ring-0 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="online" {{ request('status') === 'online' ? 'selected' : '' }}>Online</option>
                    <option value="offline" {{ request('status') === 'offline' ? 'selected' : '' }}>Offline</option>
                </select>

                {{-- Search --}}
                <div class="relative ml-auto">
                    <input type="text" name="q" data-search value="{{ request('q') }}" placeholder="Search as you type..." onkeydown="if(event.key==='Enter')this.form.submit()" class="pl-9 pr-3 py-2 text-sm border border-slate-200 rounded-lg bg-white text-slate-600 placeholder-slate-400 focus:ring-0 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 dark:placeholder-slate-500">
                    <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
            </div>
        </form>

        {{-- Results region: swapped in-place by inlineSearch --}}
        <div id="products-results" data-inline-results>
            @include('admin.products._results')
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    function toggleAll(el) {
        document.querySelectorAll('.check-one').forEach(cb => cb.checked = el.checked);
    }

    function bulkDelete() {
        const ids = Array.from(document.querySelectorAll('.check-one:checked')).map(cb => cb.value);
        if (!ids.length) { alert('No products selected.'); return; }
        if (!confirm('Delete selected products?')) return;

        fetch('{{ route("admin.products.bulk-delete") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ ids }),
        }).then(r => r.json()).then(data => {
            if (data.success) window.location.reload();
            else alert(data.message || 'Something went wrong');
        });
    }

    function toggleActive(productId, btn) {
        fetch('{{ url("admin/products") }}/' + productId + '/toggle-active', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        }).then(r => r.json()).then(data => {
            if (data.success) {
                // Toggle button background classes
                btn.classList.remove('bg-orange-500', 'bg-slate-300', 'dark:bg-slate-600');
                btn.classList.add(data.status ? 'bg-orange-500' : 'bg-slate-300');
                if (!data.status) {
                    btn.classList.add('dark:bg-slate-600');
                }
                // Toggle thumb position
                const thumb = btn.firstElementChild;
                thumb.classList.remove('translate-x-4', 'translate-x-0.5');
                thumb.classList.add(data.status ? 'translate-x-4' : 'translate-x-0.5');
            }
        });
    }

    function toggleOnline(productId, btn) {
        fetch('{{ url("admin/products") }}/' + productId + '/toggle-online', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        }).then(r => r.json()).then(data => {
            if (data.success) {
                btn.classList.remove('bg-orange-500', 'bg-slate-300', 'dark:bg-slate-600');
                btn.classList.add(data.status ? 'bg-orange-500' : 'bg-slate-300');
                if (!data.status) {
                    btn.classList.add('dark:bg-slate-600');
                }
                const thumb = btn.firstElementChild;
                thumb.classList.remove('translate-x-4', 'translate-x-0.5');
                thumb.classList.add(data.status ? 'translate-x-4' : 'translate-x-0.5');
                btn.title = data.status ? 'Sold on storefront and Quick Sell' : 'Quick Sell only';
            }
        });
    }

    function toggleTodaysDeal(productId, btn) {
        fetch('{{ url("admin/products") }}/' + productId + '/toggle-todays-deal', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        }).then(r => r.json()).then(data => {
            if (data.success) {
                btn.classList.remove('bg-orange-500', 'bg-slate-300', 'dark:bg-slate-600');
                btn.classList.add(data.status ? 'bg-orange-500' : 'bg-slate-300');
                if (!data.status) {
                    btn.classList.add('dark:bg-slate-600');
                }
                const thumb = btn.firstElementChild;
                thumb.classList.remove('translate-x-4', 'translate-x-0.5');
                thumb.classList.add(data.status ? 'translate-x-4' : 'translate-x-0.5');
            }
        });
    }
</script>
@endpush
