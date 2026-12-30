{{-- Storefront home body — reused by the home route and the auth modal pages
    so the login/register screens open over the live running storefront. --}}
<style>
    /* Self-contained effects for the storefront index (no external CSS needed).
       Classes are inert unless this page's JS adds them. */
    @keyframes svsKenBurns {
        from { transform: scale(1.08); }
        to   { transform: scale(1); }
    }
    .svs-ken-burns { animation: svsKenBurns 7s ease-out both; }

    .svs-reveal {
        opacity: 0;
        transform: translateY(22px);
        transition: opacity 0.65s ease, transform 0.65s ease;
    }
    .svs-reveal.is-visible { opacity: 1; transform: none; }

    @media (prefers-reduced-motion: reduce) {
        .svs-ken-burns { animation: none !important; }
        .svs-reveal { opacity: 1 !important; transform: none !important; transition: none !important; }
    }

    .svs-hide-scrollbar { scrollbar-width: none; }
    .svs-hide-scrollbar::-webkit-scrollbar { display: none; }

    /* Hero slider: full image on mobile (contain), standard 2.4:1 on desktop (cover) */
    .hero-slider-container {
        aspect-ratio: 12 / 5;
    }
    .hero-slider-container img {
        object-fit: contain;
    }
    @media (min-width: 640px) {
        .hero-slider-container img {
            object-fit: cover;
        }
    }
</style>

{{-- ═══ 1. HERO (contained card on cream canvas) ═══ --}}
<section class="max-w-[1800px] mx-auto px-4 pt-6 pb-2">
    <div x-data="heroSlider({{ json_encode($heroSlides, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }})"
        @mouseenter="stop()" @mouseleave="start()"
        class="relative rounded-3xl overflow-hidden shadow-brand" aria-label="Featured banners">
        <div class="relative overflow-hidden hero-slider-container">
            <template x-for="(slide, i) in slides" :key="i">
                <div x-show="i === active"
                    x-transition:enter="transition ease-out duration-700"
                    x-transition:enter-start="opacity-0 scale-105" x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="absolute inset-0"
                    :class="slide.image ? 'bg-neutral-900' : slide.background">
                    <template x-if="slide.image">
                        <img :src="slide.image" :alt="slide.name"
                            :fetchpriority="i === 0 ? 'high' : 'auto'"
                            decoding="async"
                            class="absolute inset-0 w-full h-full"
                            :class="i === active ? 'svs-ken-burns' : ''">
                    </template>
                    <div class="absolute inset-0"
                        :class="slide.image ? 'bg-gradient-to-r from-primary-900/40 via-primary-900/20 to-transparent' : 'bg-gradient-to-br from-primary-700 via-primary-600 to-primary-800'"></div>
                    <template x-if="slide.url">
                        <a :href="slide.url" class="absolute inset-0 z-[5]" :aria-label="slide.name || 'Visit banner'"></a>
                    </template>
                </div>
            </template>

            {{-- Decorative glow blobs --}}
            <div class="hidden sm:block absolute -right-24 -top-24 w-96 h-96 rounded-full bg-primary-400/30 blur-3xl pointer-events-none" aria-hidden="true"></div>
            <div class="hidden sm:block absolute right-40 bottom-0 w-72 h-72 rounded-full bg-accent-400/20 blur-3xl pointer-events-none" aria-hidden="true"></div>

            {{-- Caption overlay (empty — image-only slider) --}}


        </div>
        <div class="flex justify-center py-3 gap-1.5 sm:gap-2">
            <template x-for="(slide, i) in slides" :key="'dot' + i">
                <button type="button" @click="active = i; restart()" :aria-label="'Go to slide ' + (i + 1)"
                    class="h-1.5 sm:h-2 rounded-full transition-all duration-300"
                    :class="active === i ? 'w-6 sm:w-8' : 'w-1.5 sm:w-2'"
                    :style="active === i ? 'background-color: var(--primary-brand-color);' : 'background-color: color-mix(in srgb, var(--color-charcoal) 25%, transparent);'"></button>
            </template>
        </div>
    </div>

    {{-- Trust chips --}}
    <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5 sm:gap-3" data-reveal>
        @foreach ([['Free Delivery', 'truck'], ['Secure Payment', 'lock'], ['Easy Returns', 'arrow-path'], ['Authentic Products', 'badge-check']] as $chip)
            <span class="trust-chip inline-flex items-center gap-2 rounded-full border shadow-sm px-4 py-2 text-xs sm:text-sm font-semibold">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-brand" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    @if ($chip[1] === 'truck')<path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/>@endif
                    @if ($chip[1] === 'lock')<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>@endif
                    @if ($chip[1] === 'arrow-path')<path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>@endif
                    @if ($chip[1] === 'badge-check')<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>@endif
                </svg>
                {{ $chip[0] }}
            </span>
        @endforeach
    </div>
</section>

{{-- ═══ 2. CATEGORY QUICK-PICKS ═══ --}}
<section id="categories" class="scroll-mt-28 max-w-[1800px] mx-auto px-4 pt-14 sm:pt-16">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-7" data-reveal>
        <div>
            <p class="flex items-center gap-2 text-sm font-bold uppercase tracking-[0.18em] text-brand mb-2">
                <span class="w-6 h-0.5 rounded-full badge-brand" aria-hidden="true"></span> Shop by category
            </p>
            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-neutral-900 text-balance">Explore Categories</h2>
        </div>
        <a href="{{ route('shop.index') }}" class="btn-brand-outline group inline-flex shrink-0 items-center gap-1.5 rounded-full border bg-white px-4 py-2 text-sm font-bold shadow-sm transition">
            All Products
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
        </a>
    </div>
    <div class="flex gap-3 sm:gap-4 overflow-x-auto svs-hide-scrollbar sm:grid sm:grid-cols-3 lg:grid-cols-6 pb-2" data-reveal>
        @foreach ($featuredCategories as $category)
            <a href="{{ route('category.show', $category->slug) }}"
                class="card-secondary-bg group flex flex-col items-center gap-3 rounded-3xl p-5 border border-neutral-100 shadow-sm hover:shadow-brand-hover hover:-translate-y-1 hover:border-primary-200 transition-all duration-300 min-w-[44%] sm:min-w-0">
                <span class="w-20 h-20 sm:w-24 sm:h-24 rounded-full overflow-hidden ring-2 ring-transparent group-hover:ring-primary-500/50 group-hover:ring-offset-2 ring-offset-white transition-all duration-300 bg-primary-50">
                    @if ($category->image)
                        <img src="{{ $category->image_thumb }}" alt="{{ $category->name }}"
                            class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                    @else
                        <span class="w-full h-full brand-gradient text-white flex items-center justify-center text-2xl font-extrabold uppercase">
                            {{ substr($category->name, 0, 1) }}
                        </span>
                    @endif
                </span>
                <span class="text-center">
                    <span class="block font-bold text-[15px] sm:text-base text-neutral-800 group-hover:text-primary-600 transition line-clamp-1">{{ $category->name }}</span>
                    <span class="mt-1 inline-block text-xs font-semibold px-2.5 py-0.5 rounded-full bg-primary-50 text-primary-700 transition">
                        {{ $category->products_count }} products
                    </span>
                </span>
            </a>
        @endforeach
    </div>
</section>

{{-- ═══ 3. TODAY'S DEAL (between categories and stats) ═══ --}}
@if (($todaysDealBanner ?? null) && ($todaysDealBanner['active'] ?? false) && ($todaysDeals ?? collect())->isNotEmpty())
<section class="max-w-[1800px] mx-auto px-4 pt-14 sm:pt-16" data-reveal>
    @if (! empty($todaysDealBanner['preview']))
        <a href="{{ $todaysDealBanner['link'] ?? '' ?: route('shop.index') }}"
            class="block relative overflow-hidden rounded-3xl shadow-brand group">
            <img src="{{ $todaysDealBanner['preview'] }}" alt="Today's Deal"
                class="w-full aspect-[5/1] object-contain sm:object-cover transition duration-500 group-hover:scale-[1.02]">
            <div class="absolute inset-0 bg-gradient-to-t from-black/30 to-transparent pointer-events-none"></div>
        </a>
    @endif

    <div class="flex flex-wrap items-end justify-between gap-4 mt-8 mb-7">
        <div>
            <p class="flex items-center gap-2 text-sm font-bold uppercase tracking-[0.18em] text-primary-600 mb-2">
                <span class="w-6 h-0.5 rounded-full bg-accent-400" aria-hidden="true"></span> Don't miss out
            </p>
            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-neutral-900 text-balance">Today's Deal</h2>
            <p class="text-base text-neutral-500 mt-2">Hand-picked offers, available for a limited time</p>
        </div>
        <div x-data="dealCountdown()" x-init="start()" class="flex items-center gap-2" x-cloak>
            <template x-for="unit in ['h','m','s']" :key="unit">
                <div class="flex flex-col items-center">
                    <span class="w-12 h-12 rounded-xl bg-primary-800 text-white flex items-center justify-center text-lg font-extrabold tabular-nums"
                        x-text="time[unit]"></span>
                    <span class="text-[10px] font-bold uppercase text-neutral-400 mt-1" x-text="unit"></span>
                </div>
            </template>
        </div>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5 gap-4 sm:gap-5">
        @foreach ($todaysDeals as $product)
            <div data-reveal data-reveal-delay="{{ ($loop->index % 4) * 70 }}">
                @include('partials.product-card', ['product' => $product])
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- ═══ 4. STATS STRIP (real data) ═══ --}}
<section class="max-w-[1800px] mx-auto px-4 pt-14">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4" data-reveal>
        @foreach ([['key' => 'products', 'label' => 'Products', 'icon' => 'M3 7l9-4 9 4M3 7l9 4 9-4M3 7v10l9 4 9-4V7'], ['key' => 'categories', 'label' => 'Categories', 'icon' => 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4'], ['key' => 'orders', 'label' => 'Orders Delivered', 'icon' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z'], ['key' => 'customers', 'label' => 'Happy Customers', 'icon' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z']] as $stat)
            <div class="stat-card rounded-3xl border shadow-sm px-4 py-6 sm:px-6 sm:py-7 flex items-center gap-3 sm:gap-4">
                <span class="stat-card-icon w-10 h-10 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $stat['icon'] }}"/></svg>
                </span>
                <div class="min-w-0">
                    <p class="stat-card-count text-2xl sm:text-3xl lg:text-4xl font-extrabold leading-none">{{ number_format($stats[$stat['key']]) }}+</p>
                    <p class="stat-card-label text-sm font-semibold mt-1.5">{{ $stat['label'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- ═══ 5. BEST SELLING (grid) ═══ --}}
<section class="max-w-[1800px] mx-auto px-4 pt-16 sm:pt-20">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-7" data-reveal>
        <div>
            <p class="flex items-center gap-2 text-sm font-bold uppercase tracking-[0.18em] text-brand mb-2">
                <span class="w-6 h-0.5 rounded-full badge-brand" aria-hidden="true"></span> Customer favourites
            </p>
            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-neutral-900 text-balance">Best Selling Items</h2>
            <p class="text-base text-neutral-500 mt-2">The most-loved picks from your store</p>
        </div>
        <a href="{{ route('shop.index') }}"
            class="btn-brand-outline group inline-flex shrink-0 items-center gap-1.5 rounded-full border bg-white px-4 py-2 text-sm font-bold shadow-sm transition">
            View All
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
        </a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5 gap-4 sm:gap-5">
        @foreach ($bestSellers as $product)
            <div data-reveal data-reveal-delay="{{ ($loop->index % 4) * 70 }}">
                @include('partials.product-card', ['product' => $product])
            </div>
        @endforeach
    </div>
</section>

{{-- ═══ 6. NEW ARRIVALS ═══ --}}
<section class="max-w-[1800px] mx-auto px-4 pt-16 sm:pt-20">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-7" data-reveal>
        <div>
            <p class="flex items-center gap-2 text-sm font-bold uppercase tracking-[0.18em] text-brand mb-2">
                <span class="w-6 h-0.5 rounded-full badge-brand" aria-hidden="true"></span> Just landed
            </p>
            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-neutral-900 text-balance">New Arrivals</h2>
            <p class="text-base text-neutral-500 mt-2">Fresh on the shelf — check out the latest</p>
        </div>
        <a href="{{ route('shop.index', ['sort' => 'oldest']) }}"
            class="btn-brand-outline group inline-flex shrink-0 items-center gap-1.5 rounded-full border bg-white px-4 py-2 text-sm font-bold shadow-sm transition">
            View All
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
        </a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5 gap-4 sm:gap-5">
        @foreach ($newArrivals as $product)
            <div data-reveal data-reveal-delay="{{ ($loop->index % 4) * 70 }}">
                @include('partials.product-card', ['product' => $product])
            </div>
        @endforeach
    </div>
</section>

{{-- ═══ 7. TOP CATEGORY-WISE PRODUCTS ═══ --}}
@foreach ($curatedSections as $section)
    <section class="{{ $loop->even ? 'card-secondary-bg border-y border-neutral-100' : '' }}">
        <div class="max-w-[1800px] mx-auto px-4 py-16 sm:py-20">
            <div class="flex flex-wrap items-end justify-between gap-4 mb-7" data-reveal>
                <div>
                    <p class="flex items-center gap-2 text-sm font-bold uppercase tracking-[0.18em] text-brand mb-2">
                        <span class="w-6 h-0.5 rounded-full badge-brand" aria-hidden="true"></span> Curated for you
                    </p>
                    <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-neutral-900 text-balance">{{ $section['category']->name }}</h2>
                    <p class="text-base text-neutral-500 mt-2">Best of {{ $section['category']->name }}, hand-picked for you</p>
                </div>
                <a href="{{ route('category.show', $section['category']->slug) }}"
                    class="btn-brand-outline group inline-flex shrink-0 items-center gap-1.5 rounded-full border bg-white px-4 py-2 text-sm font-bold shadow-sm transition">
                    See All
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                </a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5 gap-4 sm:gap-5">
                @foreach ($section['products'] as $product)
                    <div data-reveal data-reveal-delay="{{ ($loop->index % 4) * 70 }}">
                        @include('partials.product-card', ['product' => $product])
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endforeach

{{-- ═══ 7.5 WATCH OUR LATEST REELS (Facebook Reels Auto-Sync) ═══ --}}
@if (! empty($fbReels))
<section class="max-w-[1800px] mx-auto px-4 pt-16 sm:pt-20"
    x-data="{ activeReel: null }"
    @keydown.escape.window="activeReel = null">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-7" data-reveal>
        <div>
            <p class="flex items-center gap-2 text-sm font-bold uppercase tracking-[0.18em] text-brand mb-2">
                <span class="w-6 h-0.5 rounded-full badge-brand" aria-hidden="true"></span> Video Showcase
            </p>
            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-neutral-900 text-balance">Watch Our Latest Reels</h2>
            <p class="text-base text-neutral-500 mt-2">See our latest products &amp; craftsmanship in action</p>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4" data-reveal>
        @foreach ($fbReels as $reel)
            <button type="button"
                @click="activeReel = {{ json_encode($reel, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
                class="group relative aspect-[9/16] rounded-2xl overflow-hidden bg-neutral-900 shadow-brand hover:shadow-brand-hover hover:-translate-y-1 transition-all duration-300 text-left focus:outline-none">
                <img src="{{ $reel['thumbnail'] }}" alt="{{ $reel['description'] ?: 'Facebook Reel' }}" loading="lazy"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/15 to-transparent"></div>

                {{-- Brand Play Button --}}
                <span class="btn-brand absolute inset-0 m-auto w-12 h-12 rounded-full flex items-center justify-center shadow-xl group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                </span>

                @if (! empty($reel['description']))
                    <p class="absolute bottom-3 left-3 right-3 text-xs font-medium text-white line-clamp-2 leading-snug">
                        {{ $reel['description'] }}
                    </p>
                @endif
            </button>
        @endforeach
    </div>

    {{-- Popup Video Modal (iframe mounts only when clicked) --}}
    <div x-show="activeReel" x-cloak
        class="fixed inset-0 z-[90] flex items-center justify-center bg-black/75 backdrop-blur-sm p-4"
        @click="activeReel = null">
        <div @click.stop class="relative w-full max-w-sm bg-black rounded-2xl overflow-hidden shadow-2xl border border-white/10">
            <button type="button" @click="activeReel = null" aria-label="Close video"
                class="absolute top-3 right-3 z-10 w-9 h-9 rounded-full bg-black/70 text-white hover:bg-black flex items-center justify-center transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <div class="aspect-[9/16] w-full bg-black">
                <template x-if="activeReel">
                    <iframe :src="activeReel.embed_url"
                        class="w-full h-full border-0"
                        allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"
                        allowfullscreen="true"></iframe>
                </template>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ═══ 8. WHY SHOP WITH US (trust band) ═══ --}}
<section class="max-w-[1800px] mx-auto px-4 pt-16 sm:pt-20" data-reveal>
    <div class="card-secondary-bg border border-neutral-100 rounded-3xl shadow-brand grid sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-neutral-100 overflow-hidden">
        @foreach ([['Fast Delivery', 'Quick and reliable shipping, straight to your doorstep.', 'truck'], ['Easy Returns', 'Changed your mind? Hassle-free returns within 30 days.', 'arrow-path'], ['Secure Payment', 'Every transaction is encrypted and fully protected.', 'lock'], ['Authentic Products', 'Sourced directly, quality you can trust.', 'badge-check']] as $item)
            <div class="flex items-start gap-4 p-6">
                <span class="w-12 h-12 rounded-2xl bg-white text-brand flex items-center justify-center shrink-0 shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                        @if ($item[2] === 'truck')<path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/>@endif
                        @if ($item[2] === 'arrow-path')<path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>@endif
                        @if ($item[2] === 'lock')<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>@endif
                        @if ($item[2] === 'badge-check')<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>@endif
                    </svg>
                </span>
                <div>
                    <h3 class="font-bold text-lg text-neutral-900">{{ $item[0] }}</h3>
                    <p class="text-sm text-neutral-500 mt-1 leading-relaxed">{{ $item[1] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- ═══ BACK TO TOP ═══ --}}
@php
    $hasChatWidget = ((bool) filter_var(setting('whatsapp_chat_enabled', false), FILTER_VALIDATE_BOOLEAN) && trim((string) setting('whatsapp_number', '')) !== '')
        || ((bool) filter_var(setting('messenger_chat_enabled', false), FILTER_VALIDATE_BOOLEAN) && trim((string) setting('messenger_username', '')) !== '');
@endphp
<div x-data="{ show: false }" @scroll.window.passive="show = window.scrollY > 480"
    x-cloak x-show="show"
    x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 translate-y-4"
    class="fixed z-40"
    style="{{ $hasChatWidget ? 'bottom: 5.5rem; right: 1.625rem;' : 'bottom: 1.25rem; right: 1.25rem;' }}">
    <button type="button" @click="window.scrollTo({ top: 0, behavior: 'smooth' })" aria-label="Back to top"
        class="btn-brand w-11 h-11 rounded-full shadow-xl flex items-center justify-center hover:-translate-y-0.5 transition">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5"/></svg>
    </button>
</div>

@push('scripts')
    <script>
        // Deal section countdown — resets to the end of the current day (local time).
        function dealCountdown() {
            return {
                time: { h: '00', m: '00', s: '00' },
                timer: null,
                target() {
                    const now = new Date();
                    const end = new Date(now);
                    end.setHours(23, 59, 59, 999);
                    return end;
                },
                pad(n) { return String(n).padStart(2, '0'); },
                tick() {
                    let diff = Math.max(0, Math.floor((this.target() - new Date()) / 1000));
                    this.time.h = this.pad(Math.floor(diff / 3600));
                    this.time.m = this.pad(Math.floor((diff % 3600) / 60));
                    this.time.s = this.pad(diff % 60);
                },
                start() {
                    this.tick();
                    this.timer = setInterval(() => this.tick(), 1000);
                }
            };
        }

        // Scroll-reveal: classes are added by JS only, so content stays visible without JS.
        (() => {
            const els = document.querySelectorAll('[data-reveal]');
            if (!els.length || !('IntersectionObserver' in window) ||
                window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

            els.forEach((el) => el.classList.add('svs-reveal'));

            const io = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                });
            }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

            els.forEach((el) => {
                const delay = el.getAttribute('data-reveal-delay');
                if (delay) el.style.transitionDelay = delay + 'ms';
                io.observe(el);
            });
        })();
    </script>
@endpush
