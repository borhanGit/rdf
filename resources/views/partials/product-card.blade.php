@php
    $media = $product->galleryMedia();
    $first = $product->image ?: placeholder_image();
    $second = $media->count() > 1 ? $media[1]->getUrl('medium') : null;
    $discount = $product->discounted_price ? format_discount_percent($product->price, $product->effective_price) : 0;
    $wishlisted = in_array($product->id, $wishlistedIds ?? []);
@endphp
<div class="card relative bg-white rounded-2xl overflow-hidden shadow-brand hover:shadow-brand-hover hover:-translate-y-1.5 transition-all duration-300 group">
    <a href="{{ route('product.show', $product->slug) }}" class="card-img-wrap block aspect-square bg-neutral-100">
        <img src="{{ $first }}" alt="{{ $product->name }}" class="card-img w-full h-full object-cover" loading="lazy">
        @if ($second)
            <img src="{{ $second }}" alt="" class="card-img card-img-2 w-full h-full object-cover" loading="lazy">
        @endif
        @if ($discount > 0)
            <span class="absolute top-3 left-3 z-10 bg-accent-400 text-white text-[11px] font-bold px-2.5 py-1 rounded-full">{{ $discount }}% OFF</span>
        @endif
        @if ($product->isOutOfStock())
            <span class="absolute bottom-3 left-3 z-10 bg-neutral-900/85 text-white text-[11px] font-semibold px-2.5 py-1 rounded-full">Sold Out</span>
        @endif
    </a>

    @auth
        <button type="button" data-wishlist-toggle data-product-id="{{ $product->id }}" data-wishlisted="{{ $wishlisted ? 'true' : 'false' }}"
            aria-label="{{ $wishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}" title="Wishlist"
            class="absolute top-3 right-3 z-10 w-10 h-10 sm:w-9 sm:h-9 rounded-full bg-white/90 backdrop-blur shadow-md flex items-center justify-center transition hover:scale-110 {{ $wishlisted ? 'text-accent-500' : 'text-neutral-500' }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="w-[18px] h-[18px] transition {{ $wishlisted ? 'fill-current' : 'fill-none' }}" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
            </svg>
        </button>
    @endauth

    <div class="p-4">
        <a href="{{ route('product.show', $product->slug) }}" class="block font-semibold text-sm leading-[1.35] text-neutral-800 line-clamp-2 min-h-[2.6em] hover:text-primary-600">
            {{ $product->name }}
        </a>
        <div class="flex items-baseline gap-2 mt-2">
            <span class="font-extrabold text-lg text-primary-700">{{ format_price($product->effective_price) }}</span>
            @if ($product->discounted_price)
                <span class="text-sm text-neutral-400 line-through">{{ format_price($product->price) }}</span>
            @endif
        </div>
        <div class="mt-3">
            @if ($product->variant_product)
                <a href="{{ route('product.show', $product->slug) }}"
                    class="block w-full text-center text-sm font-semibold bg-primary-700 text-white px-3 py-2.5 rounded-xl hover:bg-primary-800 transition-colors">
                    View Options
                </a>
            @elseif ($product->isOutOfStock())
                <span class="block w-full text-center text-sm font-semibold text-neutral-400 bg-neutral-100 px-3 py-2.5 rounded-xl">
                    Out of Stock
                </span>
            @else
                <button type="button"
                    data-add-to-cart
                    data-product-id="{{ $product->id }}"
                    data-product-name="{{ $product->name }}"
                    class="w-full text-sm font-semibold bg-primary-600 text-white px-3 py-2.5 rounded-xl hover:bg-primary-800 transition-colors disabled:opacity-40 cursor-pointer">
                    Add to Cart
                </button>
            @endif
        </div>
    </div>
</div>
