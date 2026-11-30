@auth
@php
    $unreadCount = auth()->user()->unreadNotifications()->count();
    $notifications = auth()->user()->notifications()->latest()->take(8)->get();
@endphp
<div class="relative hidden sm:block" x-data="{ open: false }">
    <button type="button" @click="open = !open"
        class="relative p-2 text-slate-400 hover:text-blue-600 hover:bg-slate-50 rounded-full transition-all dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
        @if ($unreadCount > 0)
            <span class="absolute top-1.5 right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center border-2 border-white dark:border-[#1C2434]">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
        @endif
    </button>

    {{-- Desktop: dropdown --}}
    <div x-show="open" @click.away="open = false" x-cloak x-transition
        class="hidden sm:block absolute right-0 mt-2 w-96 bg-white border border-slate-200 rounded-xl shadow-xl z-50 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700">
        <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100 dark:border-slate-700">
            <p class="font-semibold text-sm text-slate-700 dark:text-slate-200">Notifications</p>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-xs font-medium text-blue-600 hover:underline dark:text-blue-400">Mark all read</button>
                </form>
            @endif
        </div>
        <div class="max-h-96 overflow-y-auto">
            @forelse ($notifications as $notification)
                @php
                    $data = $notification->data;
                    $icon = $data['icon'] ?? 'order';
                    $isUnread = is_null($notification->read_at);
                @endphp
                <a href="{{ route('notifications.read', $notification->id) }}"
                   class="flex items-start gap-3 px-4 py-3 border-b border-slate-100 hover:bg-slate-50 transition dark:border-slate-700/60 dark:hover:bg-slate-800/60 {{ $isUnread ? '' : 'opacity-60' }}">
                    <span class="shrink-0 w-9 h-9 rounded-full flex items-center justify-center text-white
                        @if ($icon === 'star') bg-gradient-to-br from-amber-400 to-yellow-500
                        @elseif ($icon === 'paid') bg-emerald-500
                        @else bg-blue-500 @endif">
                        @if ($icon === 'star')
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                        @elseif ($icon === 'paid')
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        @else
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                        @endif
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-slate-700 dark:text-slate-200 leading-snug">{{ $data['message'] ?? '' }}</p>
                        <p class="text-xs text-slate-400 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>
                    @if ($isUnread)
                        <span class="shrink-0 mt-1.5 w-2 h-2 rounded-full bg-blue-500"></span>
                    @endif
                </a>
            @empty
                <p class="px-4 py-8 text-center text-sm text-slate-400">No notifications yet.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- Mobile: full-screen notification panel --}}
<div x-data="{ open: false }" class="sm:hidden">
    <button type="button" @click="open = true"
        class="relative p-2 text-slate-400 hover:text-blue-600 hover:bg-slate-50 rounded-full transition-all dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
        @if ($unreadCount > 0)
            <span class="absolute top-1.5 right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center border-2 border-white dark:border-[#1C2434]">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
        @endif
    </button>

    {{-- Backdrop --}}
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-black/50 z-[60]" @click="open = false"></div>

    {{-- Panel --}}
    <div x-show="open" x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
        class="fixed inset-x-0 bottom-0 z-[61] bg-white dark:bg-[#1C2434] rounded-t-3xl shadow-2xl flex flex-col"
        style="height: 85vh;">

        {{-- Drag handle --}}
        <div class="flex justify-center pt-3 pb-1">
            <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-slate-600"></div>
        </div>

        {{-- Header --}}
        <div class="flex items-center justify-between px-5 py-3 border-b border-slate-100 dark:border-slate-700">
            <h2 class="text-base font-bold text-slate-800 dark:text-white">Notifications</h2>
            <div class="flex items-center gap-3">
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button type="submit" class="text-xs font-medium text-blue-600 dark:text-blue-400">Mark all read</button>
                    </form>
                @endif
                <button @click="open = false" class="p-1.5 rounded-full hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                    <svg class="w-5 h-5 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Notification list --}}
        <div class="flex-1 overflow-y-auto overscroll-contain">
            @forelse ($notifications as $notification)
                @php
                    $data = $notification->data;
                    $icon = $data['icon'] ?? 'order';
                    $isUnread = is_null($notification->read_at);
                @endphp
                <a href="{{ route('notifications.read', $notification->id) }}" class="block">
                    <div class="flex items-start gap-3 px-5 py-4 border-b border-slate-50 dark:border-slate-700/40 active:bg-slate-50 dark:active:bg-slate-800/60 transition {{ $isUnread ? 'bg-blue-50/50 dark:bg-blue-900/10' : '' }}">
                        <span class="shrink-0 w-10 h-10 rounded-full flex items-center justify-center text-white
                            @if ($icon === 'star') bg-gradient-to-br from-amber-400 to-yellow-500
                            @elseif ($icon === 'paid') bg-emerald-500
                            @else bg-blue-500 @endif">
                            @if ($icon === 'star')
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                            @elseif ($icon === 'paid')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            @else
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                            @endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-slate-700 dark:text-slate-200 leading-snug">{{ $data['message'] ?? '' }}</p>
                            <p class="text-xs text-slate-400 dark:text-slate-500 mt-1.5">{{ $notification->created_at->diffForHumans() }}</p>
                        </div>
                        @if ($isUnread)
                            <span class="shrink-0 mt-2 w-2 h-2 rounded-full bg-blue-500"></span>
                        @endif
                    </div>
                </a>
            @empty
                <div class="flex flex-col items-center justify-center py-20 text-center">
                    <svg class="w-12 h-12 text-slate-300 dark:text-slate-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <p class="text-sm font-medium text-slate-400 dark:text-slate-500">No notifications yet</p>
                    <p class="text-xs text-slate-300 dark:text-slate-600 mt-1">You'll see order updates here</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endauth
