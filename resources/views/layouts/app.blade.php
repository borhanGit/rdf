<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' — ' . setting('site_name', 'My Store') : setting('site_name', 'My Store') }}</title>
    <meta name="description" content="{{ setting('site_tagline', '') }}">
    @if (setting('site_icon'))
        <link rel="icon" href="{{ asset('storage/' . setting('site_icon')) }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @php
        $frontendBgColor = setting('frontend_bg_color', '#fbf7f0');
        $frontendTextColor = setting('frontend_text_color', '#0f3329');
        $navbarBgColor = setting('navbar_bg_color', '#0b2620');
        $primaryBrandColor = setting('primary_brand_color', '#E60000');
        $buttonHoverColor = setting('button_hover_color', '#B80000');
        $secondaryCardBg = setting('secondary_card_bg', '#F2EFE9');
    @endphp
    <style>
        :root {
            --color-surface: {{ $frontendBgColor }};
            --color-charcoal: {{ $frontendTextColor }};
            --navbar-bg-color: {{ $navbarBgColor }};
            --primary-brand-color: {{ $primaryBrandColor }};
            --button-hover-color: {{ $buttonHoverColor }};
            --secondary-card-bg: {{ $secondaryCardBg }};
        }
        .btn-brand {
            background-color: var(--primary-brand-color) !important;
            color: #ffffff !important;
            transition: background-color 0.2s ease, opacity 0.2s ease;
        }
        .btn-brand:hover:not(:disabled) {
            background-color: var(--button-hover-color) !important;
        }
        .btn-brand-outline {
            border-color: var(--primary-brand-color) !important;
            color: var(--primary-brand-color) !important;
            transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
        }
        .btn-brand-outline:hover {
            background-color: var(--button-hover-color) !important;
            border-color: var(--button-hover-color) !important;
            color: #ffffff !important;
        }
        .badge-brand {
            background-color: var(--primary-brand-color) !important;
            color: #ffffff !important;
        }
        .text-brand {
            color: var(--primary-brand-color) !important;
        }
        .card-secondary-bg {
            background-color: var(--secondary-card-bg) !important;
        }
        .nav-link-brand:hover {
            color: var(--button-hover-color) !important;
        }
        .nav-link-brand.is-active {
            color: var(--primary-brand-color) !important;
        }
        .stat-card {
            background-color: var(--navbar-bg-color) !important;
            border-color: color-mix(in srgb, var(--color-charcoal) 12%, transparent);
            transition: border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }
        .stat-card:hover {
            border-color: var(--primary-brand-color) !important;
        }
        .stat-card-icon {
            background-color: color-mix(in srgb, var(--primary-brand-color) 10%, transparent) !important;
            color: var(--primary-brand-color) !important;
        }
        .stat-card-count {
            color: var(--primary-brand-color) !important;
        }
        .stat-card-label {
            color: var(--color-charcoal) !important;
            opacity: 0.75;
        }
        .trust-chip {
            background-color: var(--navbar-bg-color) !important;
            color: var(--color-charcoal) !important;
            border-color: color-mix(in srgb, var(--color-charcoal) 15%, transparent) !important;
        }
        .auth-input:focus {
            border-color: var(--primary-brand-color) !important;
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary-brand-color) 20%, transparent) !important;
            outline: none !important;
        }
        .auth-checkbox {
            accent-color: var(--primary-brand-color) !important;
        }
    </style>
</head>
<body class="bg-surface text-charcoal antialiased" style="background-color: {{ $frontendBgColor }}; color: {{ $frontendTextColor }};">
    <div class="min-h-screen flex flex-col">
        @include('partials.header')

        <main class="flex-1">
            @yield('content')
        </main>

        @include('partials.footer')
    </div>

    @include('partials.chat-widget')

    <script>
        window.SVS = {
            csrf: '{{ csrf_token() }}',
            cartCountUrl: '{{ route('cart.index') }}',
            addToCartUrl: '{{ route('cart.add') }}',
            wishlistToggleUrl: '{{ route('account.wishlist.toggle') }}',
            variantPriceUrl: '{{ route('product.variant-price') }}',
            currencySymbol: '{{ currency_symbol() }}'
        };
    </script>
    <script>
        // Fallback display formatters so the storefront works even before the
        // JS bundle with formatMoney/formatQuantity is deployed.
        if (!window.formatMoney) {
            const fmtMoney = (value) => {
                const n = Math.round(parseFloat(value) || 0);
                return n.toLocaleString('en-US', { maximumFractionDigits: 0 });
            };
            window.formatMoney = (value) => ((window.SVS && window.SVS.currencySymbol) || '৳') + fmtMoney(value);
            window.formatQuantity = (value) => {
                const n = parseFloat(value) || 0;
                const s = n.toLocaleString('en-US', { maximumFractionDigits: 3 });
                return (s === '-0') ? '0' : s;
            };
        }
    </script>
    <script>
        // Prevent mouse-wheel from changing number-input values (keeps page/container scrolling).
        // Mirrors the delegated handler in the JS bundle; guarded so it attaches once.
        if (!window.__numberInputWheelGuard) {
            window.__numberInputWheelGuard = true;
            const findScrollableParent = (node) => {
                let el = node.parentElement;
                while (el) {
                    const oy = getComputedStyle(el).overflowY;
                    if ((oy === 'auto' || oy === 'scroll') && el.scrollHeight > el.clientHeight) {
                        return el;
                    }
                    el = el.parentElement;
                }
                return null;
            };
            document.addEventListener('wheel', (e) => {
                const el = e.target;
                if (el && el.tagName === 'INPUT' && el.type === 'number' && el === document.activeElement) {
                    e.preventDefault();
                    let delta = e.deltaY || e.deltaX;
                    if (e.deltaMode === 1) delta *= 16;
                    else if (e.deltaMode === 2) delta *= window.innerHeight;
                    const scroller = findScrollableParent(el);
                    if (scroller) scroller.scrollBy({ top: delta, behavior: 'auto' });
                    else window.scrollBy({ top: delta, behavior: 'auto' });
                }
            }, { passive: false });
        }
    </script>
    @stack('scripts')
</body>
</html>
