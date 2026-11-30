@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="grid lg:grid-cols-4 gap-8">
        <aside class="lg:col-span-1" x-data="{ sidebarOpen: false }">
            <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden w-full flex items-center justify-between px-4 py-3 bg-white border border-neutral-200 rounded-2xl text-sm font-semibold text-neutral-700 mb-4">
                <span class="flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                    My Account
                </span>
                <svg :class="sidebarOpen ? 'rotate-180' : ''" class="w-4 h-4 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div :class="sidebarOpen ? 'block' : 'hidden lg:block'" class="bg-white border border-neutral-200 rounded-2xl p-5">
                <div class="flex items-center gap-3 mb-5">
                    <div class="relative shrink-0">
                        @if ($avatarUrl = auth()->user()->avatar_url)
                            <img src="{{ $avatarUrl }}" alt="{{ auth()->user()->name }}"
                                class="w-12 h-12 rounded-full object-cover ring-2 ring-neutral-100">
                        @else
                            <span class="w-12 h-12 rounded-full brand-gradient text-white flex items-center justify-center text-lg font-bold uppercase">
                                {{ substr(auth()->user()->name, 0, 1) }}
                            </span>
                        @endif
                        @if (app(\App\Services\StarCustomerService::class)->isStar(auth()->id(), 0))
                            <x-star-badge />
                        @endif
                    </div>
                    <div>
                        <p class="font-semibold text-sm">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-neutral-500">{{ auth()->user()->email }}</p>
                    </div>
                </div>
                <nav class="space-y-1 text-sm">
                    <a href="{{ route('account.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2.5 sm:py-2 rounded-xl min-h-[44px] {{ request()->routeIs('account.dashboard') ? 'brand-gradient text-white' : 'text-neutral-600 hover:bg-neutral-100' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg>
                        Dashboard
                    </a>
                    <a href="{{ route('account.orders') }}" class="flex items-center gap-2.5 px-3 py-2.5 sm:py-2 rounded-xl min-h-[44px] {{ request()->routeIs('account.orders*') ? 'brand-gradient text-white' : 'text-neutral-600 hover:bg-neutral-100' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/></svg>
                        My Orders
                    </a>
                    <a href="{{ route('account.profile') }}" class="flex items-center gap-2.5 px-3 py-2.5 sm:py-2 rounded-xl min-h-[44px] {{ request()->routeIs('account.profile') ? 'brand-gradient text-white' : 'text-neutral-600 hover:bg-neutral-100' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                        Manage Profile
                    </a>
                    <a href="{{ route('account.wishlist') }}" class="flex items-center gap-2.5 px-3 py-2.5 sm:py-2 rounded-xl min-h-[44px] {{ request()->routeIs('account.wishlist') ? 'brand-gradient text-white' : 'text-neutral-600 hover:bg-neutral-100' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                        <span class="flex-1">My Wishlist</span>
                        <span class="text-[10px] font-bold rounded-full px-1.5 py-0.5 {{ request()->routeIs('account.wishlist') ? 'bg-white/20 text-white' : 'bg-neutral-100 text-neutral-500' }}">{{ auth()->user()->wishlist()->count() }}</span>
                    </a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2.5 sm:py-2 rounded-xl min-h-[44px] text-neutral-600 hover:bg-neutral-100">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25"/></svg>
                            Admin Panel
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="w-full flex items-center gap-2.5 px-3 py-2.5 sm:py-2 rounded-xl min-h-[44px] text-red-600 hover:bg-red-50">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                            Sign Out
                        </button>
                    </form>
                </nav>
            </div>
        </aside>

        <div class="lg:col-span-3">
            @yield('account-content')
        </div>
    </div>
</div>
@endsection
