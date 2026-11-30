{{-- Auth modal — opens over the running storefront (khaasfood-style).
    Expects: $mode ('login'|'register'). Both forms live inside so the
    Login/Register tabs switch without leaving the page. --}}
@props(['mode' => 'login'])

<div x-data="{ open: true, mode: '{{ in_array($mode, ['login', 'register']) ? $mode : 'login' }}' }"
     x-show="open"
     x-cloak
     class="fixed inset-0 z-[80] overflow-y-auto">
    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6">

    {{-- Dimmed storefront backdrop — clicking it closes the modal --}}
    <div class="absolute inset-0 bg-charcoal/70 backdrop-blur-sm"
         @click="open = false; history.replaceState(null, '', window.location.pathname)"></div>

    {{-- Modal card --}}
    <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl shadow-black/30 p-6 sm:p-8"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-3"
         x-transition:enter-end="opacity-100 translate-y-0">

        {{-- Close (X) — top-right corner --}}
        <button type="button"
            @click="open = false; history.replaceState(null, '', window.location.pathname)"
            class="absolute top-4 right-4 p-2 -m-2 text-neutral-400 hover:text-charcoal transition-colors"
            aria-label="Close">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>

        {{-- Brand logo only (no site-name text) --}}
        <div class="flex justify-center mb-5">
            @if (setting('site_logo'))
                <img src="{{ asset('storage/' . setting('site_logo')) }}" alt="{{ setting('site_name', 'My Store') }}"
                    class="h-12 w-auto rounded-xl bg-white/95 p-1.5 object-contain shadow-md shadow-black/10">
            @else
                <span class="w-12 h-12 rounded-2xl brand-gradient flex items-center justify-center font-extrabold text-xl text-white shadow-md shadow-black/10">
                    {{ substr(setting('site_name', 'My Store'), 0, 1) }}
                </span>
            @endif
        </div>

        {{-- Tab switch --}}
        <div class="flex items-center gap-1 p-1 rounded-xl bg-neutral-100 mb-6">
            <button type="button" @click="mode = 'login'"
                class="flex-1 text-center text-sm font-semibold py-2.5 rounded-lg transition-all duration-200"
                :class="mode === 'login' ? 'bg-primary-600 text-white shadow-sm' : 'text-neutral-500 hover:text-primary-700'">Login</button>
            <button type="button" @click="mode = 'register'"
                class="flex-1 text-center text-sm font-semibold py-2.5 rounded-lg transition-all duration-200"
                :class="mode === 'register' ? 'bg-primary-600 text-white shadow-sm' : 'text-neutral-500 hover:text-primary-700'">Register</button>
        </div>

        @if ($errors->any())
            <div class="flex items-start gap-2.5 bg-danger-100/60 border border-danger-500/30 text-danger-600 rounded-xl p-3.5 text-sm mb-5" role="alert">
                <svg class="w-4.5 h-4.5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                <div class="min-w-0">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Login form --}}
        <form x-show="mode === 'login'" method="POST" action="{{ route('login.attempt') }}" class="space-y-5" x-cloak>
            @csrf

            <div>
                <label for="email" class="block text-sm font-semibold text-charcoal mb-1.5">Email or Phone</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-neutral-400">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                    </span>
                    <input id="email" type="text" name="email" value="{{ old('email') }}" required autofocus
                        autocomplete="username"
                        placeholder="you@example.com or 01XXXXXXXXX"
                        class="w-full pl-11 pr-4 py-3 text-sm rounded-xl border border-neutral-300 bg-surface/60 placeholder-neutral-400 text-charcoal focus:outline-none focus:ring-2 focus:ring-primary-500/40 focus:border-primary-500 focus:bg-white transition">
                </div>
            </div>

            <div x-data="{ show: false }">
                <label for="password" class="block text-sm font-semibold text-charcoal mb-1.5">Password</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-neutral-400">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                    </span>
                    <input id="password" :type="show ? 'text' : 'password'" name="password" required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="w-full pl-11 pr-11 py-3 text-sm rounded-xl border border-neutral-300 bg-surface/60 placeholder-neutral-400 text-charcoal focus:outline-none focus:ring-2 focus:ring-primary-500/40 focus:border-primary-500 focus:bg-white transition">
                    <button type="button" @click="show = !show" aria-label="Toggle password visibility"
                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-neutral-400 hover:text-primary-600 transition-colors">
                        <svg x-show="!show" class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <svg x-show="show" x-cloak class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2.5 text-sm text-neutral-600 cursor-pointer select-none">
                    <input type="checkbox" name="remember"
                        class="w-4 h-4 rounded border-neutral-300 text-primary-600 focus:ring-primary-500/40 focus:ring-offset-0">
                    Remember me
                </label>
                <span class="inline-flex items-center gap-1 text-[11px] font-medium text-neutral-400">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                    Secure sign-in
                </span>
            </div>

            <button type="submit"
                class="group relative w-full brand-gradient text-white rounded-xl py-3.5 text-sm font-bold tracking-wide shadow-lg shadow-primary-500/25 hover:shadow-primary-500/40 hover:-translate-y-px active:translate-y-0 transition-all focus:outline-none focus:ring-2 focus:ring-primary-500/50 focus:ring-offset-2">
                Sign In
                <svg class="w-4 h-4 inline-block ml-1.5 -mt-0.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
            </button>

            <p class="text-sm text-center text-neutral-600 mt-5">
                Don't have an account?
                <button type="button" @click="mode = 'register'" class="font-semibold text-primary-600 hover:text-primary-700 hover:underline underline-offset-2">Create one free</button>
            </p>
        </form>

        {{-- Register form --}}
        <form x-show="mode === 'register'" method="POST" action="{{ route('register.attempt') }}" class="space-y-4.5" x-cloak>
            @csrf

            <div>
                <label for="name" class="block text-sm font-semibold text-charcoal mb-1.5">Full Name</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-neutral-400">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                    </span>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                        autocomplete="name" placeholder="Your full name"
                        class="w-full pl-11 pr-4 py-3 text-sm rounded-xl border border-neutral-300 bg-surface/60 placeholder-neutral-400 text-charcoal focus:outline-none focus:ring-2 focus:ring-primary-500/40 focus:border-primary-500 focus:bg-white transition">
                </div>
            </div>

            <div>
                <label for="email" class="block text-sm font-semibold text-charcoal mb-1.5">Email</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-neutral-400">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                    </span>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required
                        autocomplete="email" placeholder="you@example.com"
                        class="w-full pl-11 pr-4 py-3 text-sm rounded-xl border border-neutral-300 bg-surface/60 placeholder-neutral-400 text-charcoal focus:outline-none focus:ring-2 focus:ring-primary-500/40 focus:border-primary-500 focus:bg-white transition">
                </div>
            </div>

            <div>
                <label for="phone" class="block text-sm font-semibold text-charcoal mb-1.5">Phone <span class="text-neutral-400 font-normal">(optional)</span></label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-neutral-400">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/></svg>
                    </span>
                    <input id="phone" type="text" name="phone" value="{{ old('phone') }}"
                        autocomplete="tel" placeholder="01XXXXXXXXX"
                        class="w-full pl-11 pr-3 py-3 text-sm rounded-xl border border-neutral-300 bg-surface/60 placeholder-neutral-400 text-charcoal focus:outline-none focus:ring-2 focus:ring-primary-500/40 focus:border-primary-500 focus:bg-white transition">
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div x-data="{ show: false }">
                    <label for="password" class="block text-sm font-semibold text-charcoal mb-1.5">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-neutral-400">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                        </span>
                        <input id="password" :type="show ? 'text' : 'password'" name="password" required
                            autocomplete="new-password" placeholder="Min. 8 characters"
                            class="w-full pl-11 pr-11 py-3 text-sm rounded-xl border border-neutral-300 bg-surface/60 placeholder-neutral-400 text-charcoal focus:outline-none focus:ring-2 focus:ring-primary-500/40 focus:border-primary-500 focus:bg-white transition">
                        <button type="button" @click="show = !show" aria-label="Toggle password visibility"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-neutral-400 hover:text-primary-600 transition-colors">
                            <svg x-show="!show" class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <svg x-show="show" x-cloak class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                </div>
                <div x-data="{ show: false }">
                    <label for="password_confirmation" class="block text-sm font-semibold text-charcoal mb-1.5">Confirm</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-neutral-400">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                        </span>
                        <input id="password_confirmation" :type="show ? 'text' : 'password'" name="password_confirmation" required
                            autocomplete="new-password" placeholder="Repeat password"
                            class="w-full pl-11 pr-11 py-3 text-sm rounded-xl border border-neutral-300 bg-surface/60 placeholder-neutral-400 text-charcoal focus:outline-none focus:ring-2 focus:ring-primary-500/40 focus:border-primary-500 focus:bg-white transition">
                        <button type="button" @click="show = !show" aria-label="Toggle password visibility"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-neutral-400 hover:text-primary-600 transition-colors">
                            <svg x-show="!show" class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <svg x-show="show" x-cloak class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit"
                class="group relative w-full brand-gradient text-white rounded-xl py-3.5 text-sm font-bold tracking-wide shadow-lg shadow-primary-500/25 hover:shadow-primary-500/40 hover:-translate-y-px active:translate-y-0 transition-all focus:outline-none focus:ring-2 focus:ring-primary-500/50 focus:ring-offset-2 !mt-6">
                Create Account
                <svg class="w-4 h-4 inline-block ml-1.5 -mt-0.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
            </button>

            <p class="text-[11px] text-neutral-400 text-center leading-relaxed !mt-4">
                By creating an account you agree to our terms and privacy policy.
            </p>

            <p class="text-sm text-center text-neutral-600 mt-5">
                Already have an account?
                <button type="button" @click="mode = 'login'" class="font-semibold text-primary-600 hover:text-primary-700 hover:underline underline-offset-2">Sign In</button>
            </p>
        </form>
    </div>
    </div>
</div>
