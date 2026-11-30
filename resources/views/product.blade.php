@extends('layouts.app')

@section('content')
@php
    $media = $product->galleryMedia();
    $choiceOptions = $product->choice_options ?? [];
    $colors = $product->colors ?? [];
    $hasVariants = $product->variant_product;
@endphp
<div class="max-w-[1800px] mx-auto px-4 py-8">
    <nav class="text-sm text-neutral-500 mb-6 flex items-center gap-2 flex-wrap">
        <a href="{{ route('home') }}" class="hover:text-primary-600 hover:underline">Home</a>
        <span class="text-neutral-300">/</span>
        <a href="{{ route('shop.index') }}" class="hover:text-primary-600 hover:underline">Shop</a>
        @if ($product->category)
            <span class="text-neutral-300">/</span>
            <a href="{{ route('category.show', $product->category->slug) }}" class="hover:text-primary-600 hover:underline">{{ $product->category->name }}</a>
        @endif
        <span class="text-neutral-300">/</span>
        <span class="text-neutral-900 font-medium line-clamp-1">{{ $product->name }}</span>
    </nav>

    <form id="variant-form" data-variant-form class="grid lg:grid-cols-2 gap-10">
        <div>
            <div class="bg-white border border-neutral-200 rounded-2xl overflow-hidden aspect-square flex items-center justify-center">
                <img src="{{ $product->image ?: placeholder_image() }}" alt="{{ $product->name }}" class="w-full h-full object-cover" id="main-image">
            </div>
            @if ($media->count() > 1 || $product->stocks->where('image', '!=', null)->count())
                <div class="flex gap-3 mt-4 overflow-x-auto pb-1">
                    @foreach ($product->stocks->where('image', '!=', null) as $stock)
                        <button type="button" class="gallery-thumb w-20 h-20 rounded-xl border-2 border-neutral-200 overflow-hidden shrink-0 hover:border-primary-600 {{ $loop->first && $media->count() <= 1 ? 'ring-2 ring-primary-600 border-primary-600' : '' }}" data-src="{{ $stock->image }}" data-variant="{{ $stock->variant }}">
                            <img src="{{ $stock->image }}" alt="{{ $stock->variant }}" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                    @foreach ($media as $m)
                        <button type="button" class="gallery-thumb w-20 h-20 rounded-xl border-2 border-neutral-200 overflow-hidden shrink-0 hover:border-primary-600 {{ $loop->first && $product->stocks->where('image', '!=', null)->count() === 0 ? 'ring-2 ring-primary-600 border-primary-600' : '' }}" data-src="{{ $m->getUrl('medium') }}">
                            <img src="{{ $m->getUrl('thumb') }}" alt="" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="lg:pl-4" x-data="initVariantPicker({{ $product->id }})">
            @if ($product->category)
                <p class="text-sm font-semibold text-primary-600 mb-2">{{ $product->category->name }}</p>
            @endif
            <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight mb-2">{{ $product->name }}</h1>

            <div class="flex items-center gap-3 mb-4">
                <span class="text-3xl font-extrabold" x-text="price !== null ? formatMoney(price) : '{{ format_price($product->effective_price) }}'"></span>
                <template x-if="originalPrice && Number(originalPrice) > Number(price)">
                    <span class="text-lg text-neutral-400 line-through" x-text="formatMoney(originalPrice)"></span>
                </template>
            </div>

            <div class="flex items-center gap-3 mb-4">
                <template x-if="!error && inStock">
                    <span class="inline-flex items-center gap-2 px-3 py-1 bg-emerald-100 text-emerald-700 rounded-full text-sm font-medium">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span x-text="'In Stock'"></span>
                    </span>
                </template>
                <template x-if="!error && !inStock">
                    <span class="inline-flex items-center gap-2 px-3 py-1 bg-primary-100 text-primary-700 rounded-full text-sm font-medium">
                        <span class="w-2 h-2 rounded-full bg-primary-600"></span> Out of Stock
                    </span>
                </template>
                <span x-show="error" x-text="error" class="inline-flex items-center gap-2 px-3 py-1 bg-amber-100 text-amber-700 rounded-full text-sm font-medium"></span>
            </div>

            @if ($hasVariants)
                <div class="space-y-5 mb-6">
                    @if (! empty($colors))
                        <div>
                            <p class="text-sm font-bold mb-2">Color</p>
                            <div class="flex gap-3 flex-wrap">
                                @foreach ($colors as $index => $hex)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="color" value="{{ $hex }}" class="swatch-input sr-only" {{ $loop->first ? 'checked' : '' }} @change="fetch()">
                                        <span class="swatch-label block w-9 h-9 rounded-full border-2 border-neutral-300" style="background: {{ $hex }}"></span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @foreach ($choiceOptions as $choice)
                        @php $attrName = \App\Models\Attribute::find($choice['attribute_id'])?->name; @endphp
                        <div>
                            <p class="text-sm font-bold mb-2">{{ $attrName }}</p>
                            <div class="flex gap-2 flex-wrap">
                                @foreach ($choice['values'] as $index => $value)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="choice_options[{{ $choice['attribute_id'] }}]" value="{{ $value }}" class="peer sr-only" {{ $loop->first ? 'checked' : '' }} @change="fetch()">
                                        <span class="inline-block px-4 py-2 rounded-xl border-2 border-neutral-300 text-sm font-medium peer-checked:border-primary-600 peer-checked:bg-primary-50 peer-checked:text-primary-700 peer-checked:font-bold hover:border-neutral-500">{{ $value }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($product->sku)
                <p class="text-sm text-neutral-500 mb-4">SKU: <span class="font-medium text-neutral-700" id="product-sku">{{ $product->sku }}</span></p>
            @endif

            @if ($product->short_description)
                <p class="text-neutral-600 mb-6">{{ $product->short_description }}</p>
            @endif

            <div class="flex flex-wrap items-center gap-3 sm:gap-4 mb-8" x-data="{ qty: 1 }">
                <div class="flex items-center border border-neutral-300 rounded-xl">
                    <button type="button" @click="qty = Math.max(1, qty - 1)" class="px-4 py-3 sm:py-2.5 text-lg hover:bg-neutral-100 min-h-[44px] flex items-center justify-center">−</button>
                    <input type="number" name="quantity" x-model.number="qty" min="1" class="w-16 text-center py-3 sm:py-2.5 focus:outline-none min-h-[44px]" aria-label="Quantity">
                    <button type="button" @click="qty++" class="px-4 py-3 sm:py-2.5 text-lg hover:bg-neutral-100 min-h-[44px] flex items-center justify-center">+</button>
                </div>

                <button type="button"
                    data-add-to-cart
                    data-product-id="{{ $product->id }}"
                    data-qty-selector="#variant-form input[name=quantity]"
                    :disabled="!inStock"
                    class="flex-1 brand-gradient text-white rounded-xl py-3.5 font-bold hover:opacity-90 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                    @if ($product->isOutOfStock() && ! $hasVariants) disabled @endif>
                    Add to Cart
                </button>
                <a href="{{ route('cart.index') }}" class="border border-neutral-300 rounded-xl py-3.5 px-5 font-semibold hover:bg-neutral-100">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
                </a>

                <input type="hidden" name="variant" value="">
            </div>

            @if ($product->description)
                <div class="bg-white border border-neutral-200 rounded-2xl p-6">
                    <h3 class="font-bold text-lg mb-3">Product Description</h3>
                    <div class="prose prose-sm max-w-none text-neutral-700">
                        {!! $product->description !!}
                    </div>
                </div>
            @endif
        </div>
    </form>

    @if ($related->isNotEmpty())
        <section class="mt-16">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight">Related Products</h2>
                    <p class="text-sm text-neutral-500 mt-1">You may also like</p>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5 gap-5">
                @foreach ($related as $relatedProduct)
                    @include('partials.product-card', ['product' => $relatedProduct])
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
