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
    @endphp
    <style>
        :root {
            --color-surface: {{ $frontendBgColor }};
            --color-charcoal: {{ $frontendTextColor }};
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
