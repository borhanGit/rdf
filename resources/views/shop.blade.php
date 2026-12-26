@extends('layouts.app')

@section('content')
<div class="max-w-[1800px] mx-auto px-4 py-8" x-data="{ showFilters: false }">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">{{ $title ?? 'Shop' }}</h1>
            <p class="text-sm text-neutral-500 mt-1">{{ $products->total() }} products</p>
        </div>
    </div>

    <!-- Mobile Filter Toggle Button -->
    <div class="lg:hidden mb-4">
        <button @click="showFilters = !showFilters" class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-neutral-200 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 transition w-full justify-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75"/></svg>
            Filters
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 transition-transform" :class="showFilters ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
        </button>
    </div>

    <div class="grid lg:grid-cols-4 gap-8">
        <aside class="lg:col-span-1">
            <div class="lg:sticky lg:top-24 space-y-6">
                <!-- Desktop: always visible. Mobile: toggleable -->
                <div x-show="showFilters || window.innerWidth >= 1024" x-collapse>
                    <form action="{{ isset($activeCategory) ? route('category.show', $activeCategory->slug) : route('shop.index') }}" method="GET" class="bg-white border border-neutral-200 rounded-2xl p-5 space-y-5">
                        <div>
                            <label class="block text-sm font-bold mb-2">Search</label>
                            <div class="flex rounded-lg border border-neutral-300 overflow-hidden focus-within:ring-2 focus-within:ring-primary-600">
                                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search..." class="flex-1 px-3 py-2.5 text-sm focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold mb-2">Categories</label>
                            <div class="space-y-1 max-h-60 overflow-y-auto">
                                <a href="{{ route('shop.index', request()->except('category', 'page', 'q')) }}"
                                    class="block text-sm py-2 rounded-md px-2 {{ empty($activeCategoryIds) ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900' }}">
                                    All Categories
                                </a>
                                @foreach ($categories as $category)
                                    <a href="{{ route('category.show', array_merge(request()->except('category', 'page', 'q'), ['slug' => $category->slug])) }}"
                                        class="block text-sm py-2 rounded-md px-2 {{ in_array($category->id, $activeCategoryIds) ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-neutral-700 font-medium hover:bg-neutral-50 hover:text-neutral-900' }}">
                                        {{ $category->name }}
                                    </a>
                                    @foreach ($category->activeChildren as $child)
                                        <a href="{{ route('category.show', array_merge(request()->except('category', 'page', 'q'), ['slug' => $child->slug])) }}"
                                            class="block text-xs py-1.5 rounded-md pl-5 pr-2 {{ in_array($child->id, $activeCategoryIds) ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-neutral-500 hover:bg-neutral-50 hover:text-neutral-900' }}">
                                            &mdash; {{ $child->name }}
                                        </a>
                                    @endforeach
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold mb-2">Price</label>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <input type="number" name="min_price" value="{{ request('min_price') }}" placeholder="Min" min="0" step="1"
                                        class="w-full border border-neutral-300 rounded-lg px-3 py-2.5 text-sm">
                                </div>
                                <div>
                                    <input type="number" name="max_price" value="{{ request('max_price') }}" placeholder="Max" min="0" step="1"
                                        class="w-full border border-neutral-300 rounded-lg px-3 py-2.5 text-sm">
                                </div>
                            </div>
                        </div>

                        <label class="flex items-center gap-2 text-sm cursor-pointer">
                            <input type="checkbox" name="in_stock" value="1" {{ request('in_stock') ? 'checked' : '' }} class="rounded border-neutral-300 text-primary-600 focus:ring-primary-600">
                            <span class="font-medium">In stock only</span>
                        </label>

                        <button class="w-full brand-gradient text-white rounded-xl py-2.5 text-sm font-bold hover:opacity-90">
                            Apply Filters
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="lg:col-span-3">
            <div class="flex justify-end mb-4">
                <select onchange="this.form.submit()" form="sort-form" class="border border-neutral-300 rounded-lg px-3 py-2.5 text-sm bg-white focus:ring-2 focus:ring-primary-600">
                    <option value="newest" {{ request('sort') === 'newest' ? 'selected' : '' }}>Newest</option>
                    <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Oldest</option>
                    <option value="price_asc" {{ request('sort') === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                    <option value="price_desc" {{ request('sort') === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                </select>
            </div>
            <form id="sort-form" method="GET" action="{{ isset($activeCategory) ? route('category.show', $activeCategory->slug) : route('shop.index') }}" class="hidden">
                @foreach (request()->except('sort', 'page') as $key => $value)
                    @if (is_array($value))
                        @foreach ($value as $v)
                            <input type="hidden" name="{{ $key }}[]" value="{{ $v }}">
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
            </form>

            @if ($products->isEmpty())
                <div class="text-center py-24 bg-white border border-neutral-200 rounded-2xl">
                    <p class="text-lg font-bold text-neutral-500 mb-2">No products found</p>
                    <a href="{{ route('shop.index') }}" class="text-sm text-primary-600 font-semibold hover:underline">Clear filters</a>
                </div>
            @else
                <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-5">
                    @foreach ($products as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
                <div class="mt-8">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
