@extends('layouts.account')

@section('account-content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight">My Wishlist</h1>
        <p class="text-sm text-neutral-500 mt-1">Products you've saved for later</p>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl p-4 text-sm">{{ session('success') }}</div>
    @endif

    @if ($products->isEmpty())
        <div class="text-center py-16 bg-white border border-neutral-200 rounded-2xl">
            <span class="inline-flex w-14 h-14 rounded-full bg-neutral-100 text-neutral-400 items-center justify-center mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
            </span>
            <p class="text-lg font-semibold text-neutral-500 mb-3">Your wishlist is empty</p>
            <p class="text-sm text-neutral-400 mb-5">Tap the heart on any product to save it here.</p>
            <a href="{{ route('shop.index') }}" class="inline-block brand-gradient text-white px-6 py-2.5 rounded-xl text-sm font-bold hover:opacity-90">Browse Products</a>
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
            @foreach ($products as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
        <div class="">{{ $products->links() }}</div>
    @endif
</div>
@endsection
