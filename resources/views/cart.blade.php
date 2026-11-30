@extends('layouts.app')

@section('content')
<div class="max-w-[1800px] mx-auto px-4 py-8">
    <h1 class="text-2xl font-extrabold tracking-tight mb-6">Shopping Cart</h1>

    @if ($items->isEmpty())
        <div class="text-center py-24 bg-white border border-neutral-200 rounded-2xl">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-16 h-16 mx-auto text-neutral-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>
            </svg>
            <p class="text-lg font-bold text-neutral-500 mb-2">Your cart is empty</p>
            <a href="{{ route('shop.index') }}" class="text-sm text-primary-600 font-semibold hover:underline">Continue Shopping</a>
        </div>
    @else
        <div class="grid lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 space-y-4">
                @foreach ($items as $item)
                    @php
                        $price = $item->cart_variation ? $item->cart_variation->effective_price : $item->effective_price;
                        $lineTotal = $price * $item->cart_quantity;
                        $img = $item->image ?: placeholder_image();
                    @endphp
                    <div class="bg-white border border-neutral-200 rounded-2xl p-4 flex gap-4" id="cart-item-{{ $item->cart_key }}">
                        <a href="{{ route('product.show', $item->slug) }}" class="w-24 h-24 rounded-xl overflow-hidden bg-neutral-100 shrink-0">
                            <img src="{{ $img }}" alt="{{ $item->name }}" class="w-full h-full object-cover">
                        </a>
                        <div class="flex-1 min-w-0">
                            <a href="{{ route('product.show', $item->slug) }}" class="font-semibold text-sm line-clamp-2 hover:text-primary-600">{{ $item->name }}</a>
                            @if ($item->cart_variant)
                                <span class="inline-block mt-1 bg-neutral-100 text-neutral-600 text-xs font-medium px-2 py-0.5 rounded-full">{{ $item->cart_variant }}</span>
                            @endif
                            <p class="text-sm text-neutral-500 mt-1">{{ format_price($price) }}</p>
                            <div class="flex items-center justify-between mt-3">
                                <div class="flex items-center border border-neutral-300 rounded-lg">
                                    <button type="button" class="cart-update px-3.5 py-2.5 sm:py-1.5 text-lg hover:bg-neutral-100 min-w-[44px] min-h-[44px] sm:min-w-0 sm:min-h-0 flex items-center justify-center" data-key="{{ $item->cart_key }}" data-qty="{{ max(1, $item->cart_quantity - 1) }}">−</button>
                                    <span class="w-12 text-center text-sm font-medium">{{ format_quantity($item->cart_quantity) }}</span>
                                    <button type="button" class="cart-update px-3.5 py-2.5 sm:py-1.5 text-lg hover:bg-neutral-100 min-w-[44px] min-h-[44px] sm:min-w-0 sm:min-h-0 flex items-center justify-center" data-key="{{ $item->cart_key }}" data-qty="{{ $item->cart_quantity + 1 }}">+</button>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold">{{ format_price($lineTotal) }}</p>
                                    <button type="button" class="cart-remove text-xs text-primary-600 hover:underline mt-1 cursor-pointer" data-key="{{ $item->cart_key }}">Remove</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="lg:col-span-1">
                <div class="bg-white border border-neutral-200 rounded-2xl p-6 sticky top-24">
                    <h2 class="font-bold text-lg mb-4">Order Summary</h2>
                    <div class="space-y-2 text-sm mb-4">
                        <div class="flex justify-between">
                            <span class="text-neutral-600">Subtotal</span>
                            <span class="font-medium" id="cart-subtotal">{{ format_price($subtotal) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-neutral-600">Shipping</span>
                            <span class="font-medium">Calculated at checkout</span>
                        </div>
                        <div class="border-t border-neutral-200 pt-3 flex justify-between">
                            <span class="font-bold">Total</span>
                            <span class="font-bold" id="cart-total">{{ format_price($subtotal) }}</span>
                        </div>
                    </div>
                    <a href="{{ route('checkout.index') }}" class="block w-full brand-gradient text-white text-center rounded-xl py-3 font-bold hover:opacity-90">
                        Proceed to Checkout
                    </a>
                    <a href="{{ route('shop.index') }}" class="block w-full text-center text-sm text-neutral-600 mt-3 hover:underline">Continue Shopping</a>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
