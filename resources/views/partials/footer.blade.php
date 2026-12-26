@php
    $footerCategories = \Illuminate\Support\Facades\Cache::remember('nav_categories', 900, fn () => \App\Models\Category::where('is_active', true)->get())->take(5);

    $socials = [
        'facebook' => [
            'label' => 'Facebook',
            'path'  => 'M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z',
        ],
        'twitter' => [
            'label' => 'Twitter',
            'path'  => 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z',
        ],
        'instagram' => [
            'label' => 'Instagram',
            'path'  => 'M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z',
        ],
        'youtube' => [
            'label' => 'YouTube',
            'path'  => 'M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z',
        ],
        'tiktok' => [
            'label' => 'TikTok',
            'path'  => 'M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z',
        ],
    ];
@endphp

<style>
    /* Plain CSS so the layout works even if Tailwind hasn't been rebuilt */
    .footer-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 2.5rem 2rem;
    }
    @media (min-width: 640px) {
        .footer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .footer-grid .footer-wide { grid-column: span 2 / span 2; }
    }
    @media (min-width: 1024px) {
        .footer-grid {
            grid-template-columns: 1.6fr 1fr 1fr 1.4fr;
            gap: 2.5rem 3rem;
        }
        .footer-grid .footer-wide { grid-column: span 1 / span 1; }
    }
</style>

<footer class="mt-16" style="background-color: {{ setting('footer_bg_color', '#0b2620') }}; color: {{ setting('footer_text_color', '#dcebe4') }};">
    <div class="max-w-[1800px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 lg:py-14">

        {{-- Responsive grid: 1 col (mobile) → 2 cols (tablet) → 4 cols (laptop/desktop) --}}
        <div class="footer-grid">

            {{-- Col 1: Brand --}}
            <div class="min-w-0 footer-wide">
                <div class="flex items-center gap-2 mb-3">
                    @php
                        $footerLogoPath = setting('footer_logo') ?: setting('site_logo');
                    @endphp
                    @if ($footerLogoPath)
                        <img src="{{ asset('storage/' . $footerLogoPath) }}" alt="{{ setting('site_name', 'My Store') }}" class="h-9 w-auto object-contain shrink-0">
                    @else
                        <span class="w-9 h-9 shrink-0 rounded-lg brand-gradient text-white flex items-center justify-center font-extrabold text-lg">{{ substr(setting('site_name', 'My Store'), 0, 1) }}</span>
                        <span class="text-xl font-bold break-words">{{ setting('site_name', 'My Store') }}</span>
                    @endif
                </div>

                @if (setting('site_tagline'))
                    <p class="text-sm leading-relaxed max-w-md">{{ setting('site_tagline') }}</p>
                @endif

                @if (setting('store_mission'))
                    <p class="text-sm leading-relaxed max-w-md mt-3 font-medium">{{ setting('store_mission') }}</p>
                @endif

                <div class="mt-4 flex flex-wrap gap-3">
                    @foreach ($socials as $key => $social)
                        @if (setting('social_' . $key))
                            <a href="{{ setting('social_' . $key) }}" target="_blank" rel="noopener noreferrer"
                               class="w-11 h-11 sm:w-9 sm:h-9 rounded-full bg-primary-800 hover:bg-primary-700 flex items-center justify-center transition-colors"
                               aria-label="{{ $social['label'] }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="{{ $social['path'] }}"/></svg>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            {{-- Col 2: Shop --}}
            <div class="min-w-0">
                <h4 class="font-semibold mb-4 text-sm uppercase tracking-wider">Shop</h4>
                <ul class="space-y-2.5 text-sm opacity-90">
                    <li><a href="{{ route('shop.index') }}" class="hover:opacity-100 transition-opacity">All Products</a></li>
                    @foreach ($footerCategories as $category)
                        <li><a href="{{ route('category.show', $category->slug) }}" class="hover:opacity-100 transition-opacity">{{ $category->name }}</a></li>
                    @endforeach
                </ul>
            </div>

            {{-- Col 3: Account --}}
            <div class="min-w-0">
                <h4 class="font-semibold mb-4 text-sm uppercase tracking-wider">Account</h4>
                <ul class="space-y-2.5 text-sm opacity-90">
                    @auth
                        <li><a href="{{ route('account.dashboard') }}" class="hover:opacity-100 transition-opacity">My Account</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="hover:opacity-100 transition-opacity">Sign In</a></li>
                        <li><a href="{{ route('register') }}" class="hover:opacity-100 transition-opacity">Register</a></li>
                    @endauth
                    <li><a href="{{ route('cart.index') }}" class="hover:opacity-100 transition-opacity">Cart</a></li>
                    <li><a href="{{ route('pages.help-support') }}" class="hover:opacity-100 transition-opacity">Help &amp; Support</a></li>
                </ul>
            </div>

            {{-- Col 4: Stay Connected --}}
            <div class="min-w-0 footer-wide">
                <h4 class="font-semibold mb-4 text-sm uppercase tracking-wider">Stay Connected</h4>
                <address class="not-italic text-sm opacity-90 leading-relaxed space-y-3">
                    @if (setting('store_name'))
                        <p class="font-medium">{{ setting('store_name') }}</p>
                    @endif
                    @if (setting('store_address'))
                        <p>{{ setting('store_address') }}</p>
                    @endif
                    @if (setting('store_phone'))
                        <p class="flex items-start gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mt-0.5 text-accent-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <a href="tel:{{ setting('store_phone') }}" class="hover:text-white break-all">{{ setting('store_phone') }}</a>
                        </p>
                    @endif
                    @if (setting('store_email'))
                        <p class="flex items-start gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mt-0.5 text-accent-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <a href="mailto:{{ setting('store_email') }}" class="hover:text-white break-all">{{ setting('store_email') }}</a>
                        </p>
                    @endif
                </address>
            </div>

        </div>

        {{-- Bottom bar --}}
        <div class="border-t border-white/10 mt-10 lg:mt-12 pt-6 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs opacity-75 text-center sm:text-left">
            <p>&copy; {{ date('Y') }} {{ setting('site_name', 'My Store') }}. All rights reserved.</p>
            <div class="flex flex-wrap justify-center gap-5">
                <span>Terms</span>
                <span>Privacy</span>
                <span>Returns</span>
            </div>
        </div>

    </div>
</footer>
