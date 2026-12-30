<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' — Admin' : 'Admin Panel' }}</title>
    @if (setting('site_icon'))
        <link rel="apple-touch-icon" href="{{ asset('storage/' . setting('site_icon')) }}">
        <link rel="icon" href="{{ asset('storage/' . setting('site_icon')) }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'],
                    },
                }
            }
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
    @vite(['resources/js/app.js'])
    <script>
        // Fallback display formatters so the admin works even before the JS
        // bundle with formatMoney/formatQuantity is deployed. Overridden by
        // the bundle once it ships (identical logic).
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
        window.expenseCategoryPicker = (categories) => ({
            categories: categories || [],
            query: '',
            selected: null,
            open: false,
            highlight: 0,
            adding: false,
            newCategory: '',
            get exactMatch() {
                const q = this.query.trim().toLowerCase();
                return !!q && this.categories.some((c) => c.toLowerCase() === q);
            },
            get matches() {
                const q = this.query.trim().toLowerCase();
                return q
                    ? this.categories.filter((c) => c.toLowerCase().includes(q))
                    : this.categories;
            },
            move(delta) {
                if (!this.open) {
                    this.open = true;
                    return;
                }
                this.highlight = Math.max(0, Math.min(this.highlight + delta, this.matches.length - 1));
            },
            choose() {
                const opt = this.matches[this.highlight];
                if (opt) this.select(opt);
            },
            select(value) {
                this.selected = value;
                this.query = value;
                this.open = false;
                this.highlight = 0;
            },
            reset() {
                this.selected = null;
                this.query = '';
                this.open = false;
                this.highlight = 0;
            },
            addCategory() {
                const name = this.newCategory.trim();
                if (!name) return;
                if (!this.categories.includes(name)) {
                    this.categories.push(name);
                }
                this.select(name);
                this.adding = false;
                this.newCategory = '';
            },
        });
    </script>
    <script>
        // Apply dark mode immediately from localStorage to prevent flash (default: dark)
        if (localStorage.getItem('darkMode') !== 'false') {
            document.documentElement.classList.add('dark');
        }
        function toggleDarkMode() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('darkMode', isDark);
            // Sync with Alpine data if available
            const body = document.querySelector('[x-data]');
            if (body && body.__x && body.__x.$data) {
                body.__x.$data.darkMode = isDark;
            }
        }
    </script>
    <script>
        function previewImages(event) {
            const previewContainer = document.querySelector('.gallery-preview');
            if (!previewContainer) return;

            previewContainer.innerHTML = '';
            previewContainer.classList.remove('hidden');

            const files = event.target.files;
            if (files) {
                Array.from(files).forEach(file => {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const div = document.createElement('div');
                        div.className = 'relative aspect-square rounded-2xl overflow-hidden ring-1 ring-slate-200 dark:ring-slate-700';
                        div.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
                        previewContainer.appendChild(div);
                    };
                    reader.readAsDataURL(file);
                });
            }
        }
    </script>
    <style type="text/tailwindcss">
        [x-cloak] { display: none !important; }

        /* Hide native number-input spinner arrows (Chrome/Edge/Safari + Firefox) */
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type="number"] {
            -moz-appearance: textfield;
            appearance: textfield;
        }

        @layer utilities {
            .custom-scrollbar::-webkit-scrollbar {
                width: 5px;
                height: 5px;
            }
            .custom-scrollbar::-webkit-scrollbar-track {
                background: transparent;
            }
            .custom-scrollbar::-webkit-scrollbar-thumb {
                background: #334155;
                border-radius: 10px;
            }
            .custom-scrollbar::-webkit-scrollbar-thumb:hover {
                background: #475569;
            }
        }
    </style>
</head>
<body class="bg-[#F1F5F9] text-[#1C2434] antialiased dark:bg-[#111827] dark:text-slate-100"
    x-data="{
        sidebarOpen: true,
        darkMode: localStorage.getItem('darkMode') !== 'false'
    }"
    x-init="
        $watch('darkMode', val => { localStorage.setItem('darkMode', val); if (val) { document.documentElement.classList.add('dark') } else { document.documentElement.classList.remove('dark') } });
        // Initialize sidebar based on viewport
        sidebarOpen = window.innerWidth >= 768;
        // Update sidebar on window resize
        window.addEventListener('resize', () => { sidebarOpen = window.innerWidth >= 768; });
    ">
    <div class="h-screen flex overflow-hidden">
        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-50 w-72 bg-[#1C2434] text-slate-300 transition-transform duration-300 ease-in-out md:static md:z-0 md:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0 z-[70]' : '-translate-x-full md:hidden'"
        >
            <div class="flex flex-col h-full">
                <!-- Sidebar Header -->
                <div class="h-20 flex items-center justify-between px-8 border-b border-slate-700/50">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0">
                        @if (setting('site_logo'))
                            <img src="{{ asset('storage/' . setting('site_logo')) }}" alt="{{ setting('site_name', 'My Store') }}" class="h-10 w-auto object-contain shrink-0">
                        @else
                            <span class="w-10 h-10 rounded-lg bg-orange-600 flex items-center justify-center font-bold text-white text-xl shrink-0">{{ substr(setting('site_name', 'My Store'), 0, 1) }}</span>
                            <span class="font-bold text-white text-xl tracking-tight truncate">{{ setting('site_name', 'My Store') }}</span>
                        @endif
                    </a>
                    <button @click="sidebarOpen = false" class="md:hidden text-slate-400 hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <!-- Sidebar Navigation -->
                <nav class="flex-1 px-3 sm:px-4 py-4 sm:py-6 space-y-0.5 sm:space-y-1 overflow-y-auto custom-scrollbar">
                    <div class="px-4 mb-4 text-xs font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-600">Menu</div>

                    @can('view_dashboard')
                    <a href="{{ route('admin.dashboard') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.dashboard') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                        Dashboard
                    </a>
                    @endcan

                    <a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
                        <span>Go Website</span>
                        <svg class="w-4 h-4 ml-auto text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                    </a>

                    @can('view_products')
                    <div class="px-4 pt-5 sm:pt-6 mb-3 sm:mb-4 text-xs font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-600">Catalog</div>
                    <a href="{{ route('admin.products.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.products.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-14L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        Products
                    </a>
                    <a href="{{ route('admin.categories.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.categories.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                        Categories
                    </a>
                    <a href="{{ route('admin.media.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.media.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        Media Gallery
                    </a>
                    <a href="{{ route('admin.attributes.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.attributes.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 11h.01M7 15h.01M13 7h.01M13 11h.01M13 15h.01M17 7h.01M17 11h.01M17 15h.01"></path></svg>
                        Attributes
                    </a>
                    @endcan

                    @canany(['view_pos', 'view_orders', 'view_customers'])
                    <div class="px-4 pt-5 sm:pt-6 mb-3 sm:mb-4 text-xs font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-600">Sales & CRM</div>
                    @endcanany
                    @can('view_pos')
                    <a href="{{ route('admin.quick-sell.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.quick-sell.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        Quick Sell
                    </a>
                    @endcan
                    @can('view_orders')
                    <a href="{{ route('admin.orders.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.orders.index') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                        Orders
                    </a>
                    @endcan
                    @can('view_customers')
                    <a href="{{ route('admin.customers.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.customers.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        Customers
                    </a>
                    @endcan
                    @canany(['view_all_staffs', 'view_inventory'])
                    <div class="px-4 pt-5 sm:pt-6 mb-3 sm:mb-4 text-xs font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-600">Operations</div>
                    @endcanany
                    @can('view_all_staffs')
                    <a href="{{ route('admin.staffs.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.staffs.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                        Staff
                    </a>
                    @endcan
                    @can('view_inventory')
                    <a href="{{ route('admin.inventory.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.inventory.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7H4v2h16V7zm2 6h-2v8a2 2 0 01-2 2H6a2 2 0 01-2-2v-8h16zm-4 0V9a4 4 0 10-8 0v4H8v8h8v-8z"></path></svg>
                        Inventory
                    </a>
                    @endcan

                    @canany(['view_reports', 'view_sms_logs'])
                    <div class="px-4 pt-5 sm:pt-6 mb-3 sm:mb-4 text-xs font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-600">Analytics</div>
                    @endcanany
                    @can('view_reports')
                    <a href="{{ route('admin.reports.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.reports.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3v18h18v-2l-4-4v-4l4-4V3H3z"></path></svg>
                        Reports
                    </a>
                    @endcan
                    @can('view_sms_logs')
                    <a href="{{ route('admin.sms-logs.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.sms-logs.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                        SMS Log
                    </a>
                    @endcan

                    @canany(['view_money', 'view_suppliers', 'view_purchases'])
                    <div class="px-4 pt-5 sm:pt-6 mb-3 sm:mb-4 text-xs font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-600">Business</div>
                    @endcanany
                    @can('view_money')
                    <a href="{{ route('admin.money.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.money.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"></path></svg>
                        Money / Cash
                    </a>
                    @endcan
                    @can('view_suppliers')
                    <a href="{{ route('admin.suppliers.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.suppliers.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        Suppliers
                    </a>
                    @endcan
                    @can('view_purchases')
                    <a href="{{ route('admin.purchases.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.purchases.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z"></path></svg>
                        Purchases
                    </a>
                    @endcan

                    @can('view_settings')
                    <div class="px-4 pt-5 sm:pt-6 mb-3 sm:mb-4 text-xs font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-600">System</div>
                    <a href="{{ route('admin.settings.index') }}"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 min-h-[44px] {{ request()->routeIs('admin.settings.*', 'admin.roles.*') ? 'bg-slate-700/50 text-white font-medium dark:bg-orange-600 dark:text-white' : 'hover:bg-slate-700/30 hover:text-white dark:hover:bg-slate-800 dark:hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        Settings
                    </a>
                    @endcan
                </nav>

                <!-- Sidebar Footer -->
                <div class="p-4 sm:p-6 border-t border-slate-700/50">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 rounded-full bg-slate-700 flex items-center justify-center text-white font-bold shrink-0">
                            {{ substr(auth()->user()->name, 0, 1) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-white truncate">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-slate-500 truncate">Administrator</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="w-full flex items-center justify-center gap-2 px-3 py-2.5 rounded-lg bg-slate-700/50 text-sm text-slate-300 hover:bg-slate-700 hover:text-white transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                            Sign Out
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col min-w-0 relative">
            <!-- Header -->
            <header class="h-16 sm:h-20 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-8 sticky top-0 z-[60] dark:bg-[#1C2434] dark:border-slate-700/50">
                <div class="flex items-center gap-3 sm:gap-4">
                    <button @click="sidebarOpen = !sidebarOpen" class="text-slate-500 hover:text-blue-600 transition-colors dark:text-slate-400 dark:hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    </button>
                    <div x-data="adminSearch()" class="relative hidden sm:block" @click.away="results = []">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </span>
                        <input type="text" x-model="query" @input.debounce.300ms="search" @keydown.escape="results = []" placeholder="Search products, orders, customers..." class="pl-10 pr-4 py-2 bg-slate-50 border-none rounded-lg text-sm w-72 focus:ring-2 focus:ring-orange-500/20 transition-all dark:bg-slate-800 dark:text-slate-300 dark:placeholder-slate-500">
                        <div x-show="results.length > 0" x-cloak
                            class="absolute top-full left-0 mt-2 w-80 bg-white border border-slate-200 rounded-xl shadow-xl py-2 z-50 max-h-72 overflow-y-auto custom-scrollbar dark:bg-[#1C2434] dark:border-slate-700">
                            <template x-for="item in results" :key="item.url">
                                <a :href="item.url" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0" :class="item.type === 'product' ? 'bg-blue-100 dark:bg-blue-900/30' : item.type === 'order' ? 'bg-emerald-100 dark:bg-emerald-900/30' : 'bg-purple-100 dark:bg-purple-900/30'">
                                        <svg x-show="item.type === 'product'" class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-14L4 7m8 4v10M4 7v10l8 4"></path></svg>
                                        <svg x-show="item.type === 'order'" class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                                        <svg x-show="item.type === 'customer'" class="w-4 h-4 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-slate-700 dark:text-slate-200 truncate" x-text="item.title"></p>
                                        <p class="text-[11px] text-slate-400 dark:text-slate-500 capitalize" x-text="item.type"></p>
                                    </div>
                                </a>
                            </template>
                            <div x-show="results.length === 0" class="px-4 py-2">
                                <p class="text-xs text-slate-400 dark:text-slate-500">No results found.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-5">
                    <!-- Clear Frontend Cache Button -->
                    @can('update_settings')
                    <form method="POST" action="{{ route('admin.settings.clear-homepage-cache') }}" class="inline">
                        @csrf
                        <button type="submit" title="Clear Frontend Cache"
                            class="inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-2 sm:py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl border border-slate-200 transition-all duration-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700">
                            <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span class="hidden md:inline">Clear Cache</span>
                        </button>
                    </form>
                    @endcan

                    <!-- Quick Sell Button -->
                    @can('view_pos')
                    <a href="{{ route('admin.quick-sell.index') }}" class="inline-flex items-center gap-2 px-3 sm:px-4 py-2 sm:py-2.5 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white text-sm font-semibold rounded-xl shadow-lg shadow-emerald-500/25 hover:shadow-emerald-500/40 hover:from-emerald-600 hover:to-emerald-700 transition-all duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        <span class="hidden sm:inline">Quick Sell</span>
                    </a>
                    @endcan

                    <!-- Add New Dropdown -->
                    @canany(['create_products', 'view_customers'])
                    <div class="relative" x-data="{ addNewOpen: false }">
                        <button @click="addNewOpen = !addNewOpen" class="inline-flex items-center gap-2 px-3 sm:px-4 py-2 sm:py-2.5 bg-gradient-to-r from-orange-500 to-orange-600 text-white text-sm font-semibold rounded-xl shadow-lg shadow-orange-500/25 hover:shadow-orange-500/40 hover:from-orange-600 hover:to-orange-700 transition-all duration-200">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                            <span class="hidden sm:inline">Add New</span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="addNewOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="addNewOpen" @click.away="addNewOpen = false" x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            class="absolute right-0 mt-2 w-52 bg-white border border-slate-200 rounded-xl shadow-xl py-2 z-50 dark:bg-[#1C2434] dark:border-slate-700">
                                @can('create_products')
                                <a href="{{ route('admin.products.create') }}" class="flex items-center gap-3 px-4 py-2.5 text-sm text-slate-700 hover:bg-orange-50 dark:text-slate-300 dark:hover:bg-orange-900/20 dark:hover:text-orange-400 transition-colors">
                                <div class="w-8 h-8 rounded-lg bg-orange-100 dark:bg-orange-900/30 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-14L4 7m8 4v10M4 7v10l8 4"></path></svg>
                                </div>
                                <div>
                                    <p class="font-semibold">Add Product</p>
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500">Create new product</p>
                                </div>
                            </a>
                            @endcan
                            @can('view_customers')
                            <a href="{{ route('admin.customers.create') }}" class="flex items-center gap-3 px-4 py-2.5 text-sm text-slate-700 hover:bg-blue-50 dark:text-slate-300 dark:hover:bg-blue-900/20 dark:hover:text-blue-400 transition-colors">
                                <div class="w-8 h-8 rounded-lg bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-4 h-4 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                                </div>
                                <div>
                                    <p class="font-semibold">Add Customer</p>
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500">Register new customer</p>
                                </div>
                            </a>
                            @endcan
                        </div>
                    </div>
                    @endcanany

                    <!-- Theme Toggle -->
                    <button @click="darkMode = !darkMode" class="p-2 text-slate-400 hover:text-blue-600 hover:bg-slate-50 rounded-full transition-all dark:hover:bg-slate-800 dark:hover:text-white">
                        <svg x-show="!darkMode" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                        <svg x-show="darkMode" x-cloak class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"></path></svg>
                    </button>

                    <!-- Notifications -->
                    @include('partials.notifications-bell')

                    <!-- User Menu -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="flex items-center gap-2 sm:gap-3 p-1 rounded-lg hover:bg-slate-50 transition-all dark:hover:bg-slate-800">
                            <div class="text-right hidden sm:block">
                                <p class="text-sm font-medium text-slate-700 leading-none dark:text-slate-200">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-slate-400 mt-1">Admin</p>
                            </div>
                            @if (auth()->user()->avatar_url)
                                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}"
                                    class="w-9 h-9 sm:w-10 sm:h-10 rounded-full object-cover border-2 border-white shadow-sm dark:border-slate-700">
                            @else
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold border-2 border-white shadow-sm dark:bg-blue-900/30 dark:text-blue-400 dark:border-slate-700">
                                    {{ substr(auth()->user()->name, 0, 1) }}
                                </div>
                            @endif
                            <svg class="w-4 h-4 text-slate-400 transition-transform hidden sm:block" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>

                        <div x-show="open" @click.away="open = false" x-cloak
                            class="absolute right-0 mt-2 w-56 bg-white border border-slate-200 rounded-xl shadow-xl py-2 z-50 dark:bg-[#1C2434] dark:border-slate-700">
                            <a href="{{ route('admin.profile') }}" class="flex items-center gap-3 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-800/50 dark:hover:text-white">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                My Profile
                            </a>
                                @can('view_settings')
                                <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-3 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-800/50 dark:hover:text-white">
                                 <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                 Account Settings
                             </a>
                             @endcan
                            <hr class="my-2 border-slate-100 dark:border-slate-700">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="w-full flex items-center gap-3 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/10">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Scrollable Content -->
            <main class="flex-1 overflow-y-auto {{ request()->routeIs('admin.quick-sell.*') ? '' : 'p-4 sm:p-8 custom-scrollbar' }}">
                <div class="{{ request()->routeIs('admin.quick-sell.*') ? 'h-full' : 'max-w-7xl mx-auto' }}">
                    @if (session('success'))
                        <div class="mb-8 flex items-center gap-3 bg-emerald-50 border border-emerald-100 text-emerald-700 px-4 py-3 rounded-xl shadow-sm dark:bg-emerald-900/20 dark:border-emerald-800/50 dark:text-emerald-400">
                            <svg class="w-5 h-5 text-emerald-500 dark:text-emerald-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                            <span class="text-sm font-medium">{{ session('success') }}</span>
                        </div>
                    @endif

                    @yield('admin-content')
                </div>
            </main>
        </div>
    </div>
    <x-media-picker-modal />
    @stack('scripts')
    <script>
        function adminSearch() {
            return {
                query: '',
                results: [],
                search() {
                    if (this.query.trim().length < 2) { this.results = []; return; }
                    fetch('{{ route("admin.search.api") }}?q=' + encodeURIComponent(this.query.trim()), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    })
                    .then(r => r.json())
                    .then(data => { this.results = data; })
                    .catch(() => { this.results = []; });
                }
            };
        }
    </script>
</body>
</html>
