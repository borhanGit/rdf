@php
    $cartCount = app(\App\Services\CartService::class)->count();
    $wishlistCount = auth()->check() ? auth()->user()->wishlist()->count() : 0;
    $navCategories = \Illuminate\Support\Facades\Cache::remember('nav_categories', 900, fn () => \App\Models\Category::topLevel()->where('is_active', true)->with('activeChildren')->orderBy('id')->get());
    $freeDeliveryMessage = app(\App\Services\FreeDeliveryService::class)->getBannerMessage();
@endphp

<!-- Top Bar -->
<div class="text-[12px]" style="background-color: {{ setting('topbar_bg_color', '#0f3329') }}; color: {{ setting('topbar_text_color', '#dcebe4') }};">
    <div class="max-w-[1800px] mx-auto px-4 py-2 flex items-center justify-between gap-2">
        @if (isset($freeDeliveryMessage) && $freeDeliveryMessage)
        <p class="hidden sm:flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 18.75a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM19.5 18.75a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM2.25 3h1.2c.71 0 1.33.47 1.51 1.15l1.58 6.32a2.25 2.25 0 002.18 1.7h8.06a2.25 2.25 0 002.18-1.7l1.28-5.12H6.12"/>
            </svg>
            <span class="flex items-center gap-1.5 text-orange-300 font-medium">
                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                {{ $freeDeliveryMessage }}
            </span>
        </p>
        @endif
        <div class="flex items-center gap-4 sm:ml-auto">
            @auth
                @unless(auth()->user()->isAdmin())
                    <a href="{{ route('account.dashboard') }}" class="hover:text-white transition-colors">My Account</a>
                @endunless
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="hidden md:inline hover:text-white transition-colors">Admin Panel</a>
                @endif
            @endauth
        </div>
    </div>
</div>

<!-- Main Header -->
<header class="bg-white border-b border-neutral-200 sticky top-0 z-40 shadow-sm" x-data="{ mobileMenu: false, mobileSearch: false }">
    <div class="max-w-[1800px] mx-auto px-4">
        <div class="flex items-center justify-between gap-1.5 sm:gap-3 lg:gap-4 h-14 lg:h-18">
            <!-- Hamburger Button (mobile only) -->
            <button @click="mobileMenu = !mobileMenu" class="lg:hidden p-2 -ml-2 rounded-full hover:bg-primary-50 text-neutral-600 transition" :class="mobileMenu ? 'bg-primary-50 text-primary-600' : ''">
                <svg x-show="!mobileMenu" xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                </svg>
                <svg x-show="mobileMenu" xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" x-cloak>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

            <!-- Logo -->
            <a href="{{ route('home') }}" class="flex items-center gap-3 min-w-0 group shrink-0" aria-label="{{ setting('site_name', 'My Store') }} - Home">
                @if (setting('site_logo'))
                    <img src="{{ asset('storage/' . setting('site_logo')) }}" alt="{{ setting('site_name', 'My Store') }}" class="h-9 sm:h-10 lg:h-12 w-auto object-contain shrink-0">
                @else
                    <span class="h-9 sm:h-10 lg:h-12 w-auto min-w-[100px] sm:min-w-[120px] rounded-lg brand-gradient text-white flex items-center justify-center font-extrabold text-base sm:text-2xl shrink-0 shadow-sm px-3 sm:px-4">{{ setting('site_name', 'My Store') }}</span>
                @endif
            </a>

            <!-- Search Bar - Desktop -->
            <div class="hidden lg:flex flex-1 max-w-3xl mx-8">
                <form action="{{ route('shop.index') }}" method="GET" class="flex w-full rounded-lg border border-neutral-300 overflow-hidden focus-within:ring-2 focus-within:ring-primary-500 focus-within:border-primary-500 transition bg-white">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search products, categories..."
                        class="flex-1 px-5 py-2.5 text-sm focus:outline-none bg-transparent">
                    <button class="btn-brand px-6 py-2.5 text-sm font-medium transition flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                        </svg>
                        <span class="hidden lg:inline">Search</span>
                    </button>
                </form>
            </div>

                <!-- User Actions - Right -->
            <div class="flex items-center gap-0.5 sm:gap-2 shrink-0">
                <!-- Mobile Search Toggle -->
                <button @click="mobileSearch = !mobileSearch; if(mobileSearch) $nextTick(() => $refs.mobileSearchInput.focus())" class="lg:hidden p-2 sm:p-2.5 rounded-full hover:bg-primary-50 text-neutral-600 hover:text-primary-600 transition" :class="mobileSearch ? 'bg-primary-50 text-primary-600' : ''">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 lg:w-6 lg:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                    </svg>
                </button>

                <!-- Notifications -->
                @include('partials.notifications-bell')

                <!-- Wishlist -->
                <a href="{{ route('account.wishlist') }}" class="hidden sm:block relative p-2 sm:p-2.5 rounded-full hover:bg-primary-50 text-neutral-600 hover:text-primary-600 transition group" title="Wishlist">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 lg:w-6 lg:h-6 transition-transform group-hover:scale-110" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
                    </svg>
                    <span id="wishlist-count" class="badge-brand absolute -top-0.5 -right-0.5 text-[10px] font-bold rounded-full min-w-5 h-5 px-1 flex items-center justify-center {{ $wishlistCount > 0 ? '' : 'hidden' }}">{{ $wishlistCount }}</span>
                </a>

                <!-- Cart -->
                <a href="{{ route('cart.index') }}" class="relative p-2 sm:p-2.5 rounded-full hover:bg-primary-50 text-neutral-600 hover:text-primary-600 transition group" title="Cart">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 lg:w-6 lg:h-6 transition-transform group-hover:scale-110" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>
                    </svg>
                    <span id="cart-count" class="badge-brand absolute -top-0.5 -right-0.5 text-[10px] font-bold rounded-full min-w-5 h-5 px-1 flex items-center justify-center {{ $cartCount > 0 ? '' : 'hidden' }}">{{ $cartCount }}</span>
                </a>

                <!-- User Menu -->
                @auth
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="relative flex items-center gap-2 p-1 sm:p-1.5 rounded-full hover:bg-primary-50 transition">
                            @if (auth()->user()->avatar_url)
                                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-8 h-8 lg:w-9 lg:h-9 rounded-full object-cover shadow-sm">
                            @else
                                <span class="w-8 h-8 lg:w-9 lg:h-9 rounded-full brand-gradient text-white flex items-center justify-center text-sm font-semibold uppercase shadow-sm">{{ substr(auth()->user()->name, 0, 1) }}</span>
                            @endif
                            @if (app(\App\Services\StarCustomerService::class)->isStar(auth()->id(), 0))
                                <x-star-badge size="sm" />
                            @endif
                        </button>
                        <div x-show="open" @click.outside="open = false" class="absolute right-0 mt-2 w-56 bg-white border border-neutral-200 rounded-2xl shadow-xl py-2 z-50" x-cloak>
                            <div class="px-4 py-3 border-b border-neutral-100">
                                <p class="text-sm font-semibold text-neutral-900">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-neutral-500 truncate">{{ auth()->user()->email }}</p>
                            </div>
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-sm text-neutral-700 hover:bg-primary-50 hover:text-primary-700 rounded-lg mx-2 transition">Admin Panel</a>
                            @else
                                <a href="{{ route('account.dashboard') }}" class="block px-4 py-2 text-sm text-neutral-700 hover:bg-primary-50 hover:text-primary-700 rounded-lg mx-2 transition">My Account</a>
                                <a href="{{ route('account.wishlist') }}" class="block px-4 py-2 text-sm text-neutral-700 hover:bg-primary-50 hover:text-primary-700 rounded-lg mx-2 transition">My Wishlist</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="w-full text-left px-4 py-2 text-sm text-primary-600 hover:bg-primary-50 rounded-lg mx-2 transition">Sign Out</button>
                            </form>
                        </div>
                    </div>
                @else
<a href="{{ route('login') }}" class="p-2 sm:p-2.5 rounded-full hover:bg-primary-50 text-neutral-600 hover:text-primary-600 transition sm:hidden" title="Sign In">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
    </svg>
</a>
                    <a href="{{ route('login') }}" class="text-sm font-semibold text-neutral-700 hover:text-primary-600 px-3 py-2 hidden sm:block transition">Sign In</a>
                    <a href="{{ route('register') }}" class="btn-brand text-sm font-semibold px-5 py-2.5 rounded-full hover:shadow-lg transition hidden sm:block">Register</a>
                @endauth
            </div>
        </div>
    </div>

    <!-- Mobile Search Bar (toggleable) -->
    <div x-show="mobileSearch" x-collapse x-cloak class="lg:hidden border-t border-neutral-100 bg-white px-4 py-3">
        <form action="{{ route('shop.index') }}" method="GET" class="flex w-full rounded-xl border border-neutral-300 overflow-hidden focus-within:ring-2 focus-within:ring-primary-500 focus-within:border-primary-500 transition bg-white">
            <input x-ref="mobileSearchInput" type="text" name="q" value="{{ request('q') }}" placeholder="Search products, categories..."
                class="flex-1 px-4 py-3 text-sm focus:outline-none bg-transparent">
            <button class="btn-brand px-5 py-3 text-sm font-medium transition flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
            </button>
        </form>
    </div>

    <!-- Desktop Navigation Bar -->
    <nav class="hidden lg:block border-t border-black/10 relative z-30" style="background-color: {{ setting('navbar_bg_color', '#0b2620') }}; color: {{ setting('navbar_text_color', '#ffffff') }};">
        <div class="max-w-[1800px] mx-auto px-4">
            <div class="flex items-center flex-wrap gap-1">
                <a href="{{ route('home') }}" class="nav-link-brand px-4 py-4.5 text-sm font-medium transition whitespace-nowrap {{ request()->routeIs('home') ? 'is-active bg-black/15' : '' }}">Home</a>
                <a href="{{ route('shop.index') }}" class="nav-link-brand px-4 py-4.5 text-sm font-medium transition whitespace-nowrap {{ request()->routeIs('shop.index') ? 'is-active bg-black/15' : '' }}">All Products</a>
                @foreach ($navCategories as $category)
                    @if ($category->activeChildren->isNotEmpty())
                        <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                            <a href="{{ route('category.show', $category->slug) }}"
                                class="nav-link-brand inline-flex items-center gap-1 px-4 py-4.5 text-sm font-medium transition whitespace-nowrap {{ request()->is('category/' . $category->slug) ? 'is-active bg-black/15' : '' }}">
                                <span>{{ $category->name }}</span>
                                <svg class="w-3.5 h-3.5 opacity-75 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                                </svg>
                            </a>
                            <div x-show="open" x-cloak
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 translate-y-0"
                                x-transition:leave-end="opacity-0 translate-y-1"
                                class="absolute left-0 top-full min-w-[210px] bg-white text-neutral-800 rounded-b-xl shadow-xl border border-neutral-100 py-1.5 z-50">
                                @foreach ($category->activeChildren as $child)
                                    <a href="{{ route('category.show', $child->slug) }}"
                                        class="nav-link-brand block px-4 py-2 text-sm font-medium hover:bg-neutral-50 transition {{ request()->is('category/' . $child->slug) ? 'is-active bg-neutral-50 font-semibold' : '' }}">
                                        {{ $child->name }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <a href="{{ route('category.show', $category->slug) }}" class="nav-link-brand px-4 py-4.5 text-sm font-medium transition whitespace-nowrap {{ request()->is('category/' . $category->slug) ? 'is-active bg-black/15' : '' }}">{{ $category->name }}</a>
                    @endif
                @endforeach
                @if ($navCategories->isEmpty())
                    <a href="{{ route('admin.categories.index') }}" class="nav-link-brand px-4 py-4.5 text-sm font-medium transition whitespace-nowrap">Add Categories</a>
                @endif
            </div>
        </div>
    </nav>

    <!-- Mobile Navigation Drawer -->
    <div x-show="mobileMenu" x-collapse x-cloak class="lg:hidden border-t border-neutral-100 bg-white">
        <div class="max-w-[1800px] mx-auto px-4 py-4 space-y-1">
            <a href="{{ route('home') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('home') ? 'bg-primary-50 text-primary-700' : 'text-neutral-700 hover:bg-neutral-50' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                Home
            </a>
            <a href="{{ route('shop.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('shop.index') ? 'bg-primary-50 text-primary-700' : 'text-neutral-700 hover:bg-neutral-50' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72L4.318 3.44A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72m-13.5 8.65h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .415.336.75.75.75z"/></svg>
                All Products
            </a>
            @foreach ($navCategories as $category)
                <a href="{{ route('category.show', $category->slug) }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition {{ request()->is('category/' . $category->slug) ? 'bg-primary-50 text-primary-700' : 'text-neutral-700 hover:bg-neutral-50' }}">
                    {{ $category->name }}
                </a>
                @foreach ($category->activeChildren as $child)
                    <a href="{{ route('category.show', $child->slug) }}" class="flex items-center gap-2 pl-8 pr-4 py-2 rounded-xl text-xs font-medium transition {{ request()->is('category/' . $child->slug) ? 'bg-primary-50 text-primary-700' : 'text-neutral-500 hover:bg-neutral-50' }}">
                        <span>&mdash;</span> {{ $child->name }}
                    </a>
                @endforeach
            @endforeach
            @if ($navCategories->isEmpty())
                <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-neutral-700 hover:bg-neutral-50 transition">Add Categories</a>
            @endif

            <div class="border-t border-neutral-100 mt-3 pt-3">
                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-neutral-700 hover:bg-neutral-50 transition">
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75"/></svg>
                            Admin Panel
                        </a>
                    @else
                        <a href="{{ route('account.dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-neutral-700 hover:bg-neutral-50 transition">
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                            My Account
                        </a>
                    @endif
                @else
<a href="{{ route('login') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-primary-600 hover:bg-primary-50 transition">
    <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
    </svg>
    Sign In
</a>
                    <a href="{{ route('register') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-neutral-700 hover:bg-neutral-50 transition">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21c-2.331 0-4.512-.645-6.374-1.766z"/></svg>
                        Register
                    </a>
                @endauth
            </div>
        </div>
    </div>
</header>
