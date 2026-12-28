@extends('layouts.admin')

@section('admin-content')
<div x-data="{ activeTab: '{{ request('tab', 'branding') }}' }" class="flex flex-col">
    {{-- Page header (spans above the whole settings panel) --}}
    <header class="flex flex-col gap-1 mb-6">
        <h1 class="text-2xl font-bold text-slate-800 tracking-tight dark:text-white">Store Settings</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Manage your store profile, payments, banners and rewards. Each section saves on its own.</p>
    </header>

    {{-- Validation error summary (backend), shown when any form fails validation --}}
    @if ($errors->any())
        <div role="alert" class="mb-6 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-2xl p-4 sm:p-5">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <div>
                    <p class="text-sm font-bold text-red-700 dark:text-red-400">Please fix the following before saving:</p>
                    <ul class="mt-1.5 space-y-1 text-sm text-red-600 dark:text-red-300 list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <div class="flex flex-col lg:flex-row gap-6">
        {{-- Sidebar navigation --}}
        <aside class="w-full lg:w-64 flex-shrink-0">
            {{-- Sticky, but capped to the viewport with internal scrolling so the
                 tab list can never be clipped by the bottom of the screen.
                 top-20 aligns the card's top with the content card beside it. --}}
            <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden lg:sticky lg:top-20 lg:max-h-[calc(100vh-12rem)] lg:overflow-y-auto custom-scrollbar">
                <nav class="flex flex-col p-2">
                    @php
                        $tabs = [
                            'branding' => ['label' => 'Branding', 'icon' => 'M3 9l9-6 9 6v11a2 2 0 01-2 2H5a2 2 0 01-2-2V9z'],
                            'payments' => ['label' => 'Payment Methods', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v9a2 2 0 002 2z'],
                            'star' => ['label' => 'Star Customer', 'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z'],
                            'sms' => ['label' => 'SMS Reminders', 'icon' => 'M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
                            'slider' => ['label' => 'Homepage', 'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z'],
                            'chat' => ['label' => 'Chat', 'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
                            'reels' => ['label' => 'Facebook Reels', 'icon' => 'M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z'],
                            'help' => ['label' => 'Help & Support', 'icon' => 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                        ];

                        if (auth()->user()->can('view_staff_roles')) {
                            $tabs['roles'] = ['label' => 'Roles & Permissions', 'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'];
                        }
                    @endphp
                    @foreach ($tabs as $key => $tab)
                        <button @click="activeTab = '{{ $key }}'"
                            :class="activeTab === '{{ $key }}' ? 'bg-orange-50 text-orange-600 dark:bg-orange-900/20 dark:text-orange-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'"
                            class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-bold transition-all text-left">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $tab['icon'] }}"></path></svg>
                            {{ $tab['label'] }}
                        </button>
                    @endforeach
                </nav>
            </div>
        </aside>

        {{-- Sections (one tab visible at a time — no space-y here, it would
             offset every tab after the first and misalign with the nav card) --}}
        <div class="flex-grow min-w-0">

            {{-- Branding --}}
            @can('update_settings')
            <form x-show="activeTab === 'branding'" x-cloak method="POST"
                action="{{ route('admin.settings.branding.update') }}" enctype="multipart/form-data">
                @csrf
                <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-6">
                    <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-6 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l9-6 9 6v11a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path></svg>
                        </span>
                        Store Profile
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div x-data="{ selectedMediaId: '', selectedPreview: '' }">
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Store Logo</label>
                            <input type="hidden" name="logo_media_id" :value="selectedMediaId">
                            <div class="flex flex-wrap items-center gap-3">
                                <button type="button"
                                    @click="window.openMediaPicker({ onSelect: (item) => { selectedMediaId = item.id; selectedPreview = item.thumb_url; } })"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-orange-300 dark:border-orange-700 bg-orange-50/50 dark:bg-orange-900/10 text-xs font-bold text-orange-600 dark:text-orange-400 hover:bg-orange-100/70 dark:hover:bg-orange-900/25 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    Select from Media
                                </button>
                                <p class="text-[11px] text-orange-500 font-medium">Recommended: 200 x 60 px (PNG/SVG with transparent background)</p>
                            </div>
                            @error('logo')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                            <template x-if="selectedPreview">
                                <div class="mt-3 flex items-center gap-3">
                                    <img :src="selectedPreview" alt="Selected logo" class="w-14 h-14 rounded-xl object-contain border border-orange-300 bg-white p-1">
                                    <p class="text-xs text-orange-600 font-medium">Selected from Media Library (save to apply).</p>
                                </div>
                            </template>
                            @if ($settings['site_logo'])
                                <div class="mt-3 flex items-center gap-3" x-show="!selectedPreview">
                                    <img src="{{ asset('storage/' . $settings['site_logo']) }}" alt="Logo preview" class="w-14 h-14 rounded-xl object-contain border border-neutral-200 dark:border-slate-700 bg-white p-1">
                                    <p class="text-xs text-neutral-500 dark:text-slate-400">Current logo.</p>
                                </div>
                            @endif
                        </div>
                        <div x-data="{ selectedMediaId: '', selectedPreview: '' }">
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Site Icon (Favicon)</label>
                            <input type="hidden" name="favicon_media_id" :value="selectedMediaId">
                            <div class="flex flex-wrap items-center gap-3">
                                <button type="button"
                                    @click="window.openMediaPicker({ onSelect: (item) => { selectedMediaId = item.id; selectedPreview = item.thumb_url; } })"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-orange-300 dark:border-orange-700 bg-orange-50/50 dark:bg-orange-900/10 text-xs font-bold text-orange-600 dark:text-orange-400 hover:bg-orange-100/70 dark:hover:bg-orange-900/25 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    Select from Media
                                </button>
                                <p class="text-[11px] text-orange-500 font-medium">Recommended: 32 x 32 px or 192 x 192 px (square, PNG/ICO)</p>
                            </div>
                            @error('favicon')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                            <template x-if="selectedPreview">
                                <div class="mt-3 flex items-center gap-3">
                                    <img :src="selectedPreview" alt="Selected favicon" class="w-10 h-10 rounded-lg object-contain border border-orange-300 bg-white p-1">
                                    <p class="text-xs text-orange-600 font-medium">Selected from Media Library (save to apply).</p>
                                </div>
                            </template>
                            @if ($settings['site_icon'])
                                <div class="mt-3 flex items-center gap-3" x-show="!selectedPreview">
                                    <img src="{{ asset('storage/' . $settings['site_icon']) }}" alt="Favicon preview" class="w-10 h-10 rounded-lg object-contain border border-neutral-200 dark:border-slate-700 bg-white p-1">
                                    <p class="text-xs text-neutral-500 dark:text-slate-400">Current icon.</p>
                                </div>
                            @endif
                        </div>
                        <div class="md:col-span-2" x-data="{ selectedMediaId: '', selectedPreview: '', removeLogo: false }">
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Footer Logo <span class="normal-case font-normal text-slate-400">(optional — falls back to Store Logo if empty)</span></label>
                            <input type="hidden" name="footer_logo_media_id" :value="selectedMediaId">
                            <input type="hidden" name="remove_footer_logo" :value="removeLogo ? '1' : '0'">
                            <div class="flex flex-wrap items-center gap-3">
                                <button type="button"
                                    @click="window.openMediaPicker({ onSelect: (item) => { selectedMediaId = item.id; selectedPreview = item.thumb_url; removeLogo = false; } })"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-orange-300 dark:border-orange-700 bg-orange-50/50 dark:bg-orange-900/10 text-xs font-bold text-orange-600 dark:text-orange-400 hover:bg-orange-100/70 dark:hover:bg-orange-900/25 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    Select from Media
                                </button>
                                <p class="text-[11px] text-orange-500 font-medium">Recommended: 200 x 60 px (PNG/SVG/WebP with transparent background)</p>
                            </div>
                            @error('footer_logo')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                            <template x-if="selectedPreview">
                                <div class="mt-3 flex items-center gap-3">
                                    <img :src="selectedPreview" alt="Selected footer logo" class="w-14 h-14 rounded-xl object-contain border border-orange-300 bg-white p-1">
                                    <p class="text-xs text-orange-600 font-medium">Selected from Media Library (save to apply).</p>
                                </div>
                            </template>
                            @if ($settings['footer_logo'])
                                <div class="mt-3 flex items-center gap-3" x-show="!selectedPreview && !removeLogo">
                                    <img src="{{ asset('storage/' . $settings['footer_logo']) }}" alt="Footer logo preview" class="w-14 h-14 rounded-xl object-contain border border-neutral-200 dark:border-slate-700 bg-white p-1">
                                    <p class="text-xs text-neutral-500 dark:text-slate-400">Current footer logo.</p>
                                    <button type="button" @click="removeLogo = true; selectedMediaId = ''" class="text-xs font-semibold text-red-500 hover:underline">Remove</button>
                                </div>
                                <p x-show="removeLogo" x-cloak class="mt-2 text-xs font-medium text-red-500">Footer logo will be removed when you save.</p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Site Name *</label>
                            <input type="text" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" required maxlength="255"
                                class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200" placeholder="e.g. My Store">
                            @error('site_name')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Currency *</label>
                            <select name="currency" required class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                @foreach (['USD' => 'USD ($)', 'EUR' => 'EUR (€)', 'GBP' => 'GBP (£)', 'BDT' => 'BDT (৳)', 'INR' => 'INR (₹)', 'PKR' => 'PKR (₨)', 'AED' => 'AED', 'MYR' => 'MYR (RM)'] as $code => $label)
                                    <option value="{{ $code }}" {{ $settings['currency'] === $code ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('currency')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Site Tagline</label>
                            <input type="text" name="site_tagline" value="{{ old('site_tagline', $settings['site_tagline']) }}" maxlength="500"
                                class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200" placeholder="A short tagline for your store">
                            <p class="text-[11px] text-slate-400 mt-1">Max 500 characters. Shown in the footer under your store name.</p>
                            @error('site_tagline')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Store Mission</label>
                            <textarea name="store_mission" rows="2" maxlength="500"
                                class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200 resize-none" placeholder="e.g. To deliver quality products at honest prices">{{ old('store_mission', $settings['store_mission'] ?? '') }}</textarea>
                            <p class="text-[11px] text-slate-400 mt-1">Max 500 characters.</p>
                            @error('store_mission')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Store Address</label>
                            <textarea name="store_address" rows="2" maxlength="500"
                                class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200 resize-none" placeholder="e.g. 28 Kazi Nazrul Islam Ave, Navana Zohura Square, Dhaka 1000">{{ old('store_address', $settings['store_address'] ?? '') }}</textarea>
                            @error('store_address')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Store Phone</label>
                            <input type="text" name="store_phone" value="{{ old('store_phone', $settings['store_phone'] ?? '') }}" maxlength="50"
                                class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200" placeholder="+880 1XXXXXXXXX">
                            @error('store_phone')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Store Email</label>
                            <input type="email" name="store_email" value="{{ old('store_email', $settings['store_email'] ?? '') }}" maxlength="255"
                                class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200" placeholder="contact@yourstore.com">
                            @error('store_email')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="flex justify-end pt-6 mt-6 border-t border-slate-100 dark:border-slate-700/50">
                        <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">Save Profile</button>
                    </div>
                </div>
            </form>
            @endcan

            {{-- Payment Methods --}}
            <div x-show="activeTab === 'payments'" x-cloak x-data="{ openStripe: true, openSslcommerz: true, openPayment: true, openFreeDelivery: true }" class="space-y-6">

                {{-- Stripe Configuration (collapsible) --}}
                @can('update_settings')
                <form method="POST" action="{{ route('admin.settings.stripe.update') }}">
                    @csrf
                    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden">
                        <button type="button" @click="openStripe = !openStripe"
                            class="w-full flex items-center justify-between p-6 text-left">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path></svg>
                                </span>
                                Credit Card (Stripe)
                            </h3>
                            <svg :class="openStripe ? 'rotate-180' : ''" class="w-5 h-5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="openStripe" x-collapse>
                            <div class="px-6 pb-6 space-y-6">
                                @php $activeMethods = collect(explode(',', $settings['payment_methods']))->map(fn ($m) => trim($m))->filter()->all(); @endphp
                                <label class="flex items-center gap-3 p-4 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer hover:border-orange-400 transition-all">
                                    <input type="checkbox" name="stripe_enabled" value="1" {{ in_array('stripe', $activeMethods) ? 'checked' : '' }} class="rounded border-slate-300 dark:border-slate-600 dark:bg-slate-700 w-5 h-5 text-orange-600 focus:ring-orange-500">
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Enable Stripe</span>
                                    </span>
                                </label>
                                @error('stripe_enabled')<p class="text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror

                                <div class="border-t border-slate-100 dark:border-slate-700/50 pt-6 space-y-4">
                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Publishable Key</label>
                                        <input type="text" name="stripe_key" value="{{ old('stripe_key', $settings['stripe_key']) }}"
                                            class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm font-mono focus:ring-2 focus:ring-orange-500 dark:text-slate-200" placeholder="pk_live_...">
                                        @error('stripe_key')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Secret Key</label>
                                        <input type="password" name="stripe_secret" value="{{ old('stripe_secret', $settings['stripe_secret']) }}"
                                            class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm font-mono focus:ring-2 focus:ring-orange-500 dark:text-slate-200" placeholder="sk_live_...">
                                        @error('stripe_secret')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                    </div>
                                </div>
                            </div>
                            <div class="px-6 pb-6 flex justify-end">
                                <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">Save Stripe</button>
                            </div>
                        </div>
                    </div>
                </form>
                @endcan

                {{-- SSLCommerz Configuration (collapsible) --}}
                @can('update_settings')
                <form method="POST" action="{{ route('admin.settings.sslcommerz.update') }}">
                    @csrf
                    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden">
                        <button type="button" @click="openSslcommerz = !openSslcommerz"
                            class="w-full flex items-center justify-between p-6 text-left">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v9a2 2 0 002 2z"></path></svg>
                                </span>
                                SSLCommerz (Cards &amp; Mobile Banking)
                            </h3>
                            <svg :class="openSslcommerz ? 'rotate-180' : ''" class="w-5 h-5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="openSslcommerz" x-collapse>
                            <div class="px-6 pb-6 space-y-6">
                                <label class="flex items-center gap-3 p-4 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer hover:border-orange-400 transition-all">
                                    <input type="checkbox" name="sslcommerz_enabled" value="1" {{ in_array('sslcommerz', $activeMethods) ? 'checked' : '' }} class="rounded border-slate-300 dark:border-slate-600 dark:bg-slate-700 w-5 h-5 text-orange-600 focus:ring-orange-500">
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Enable SSLCommerz</span>
                                    </span>
                                </label>
                                @error('sslcommerz_enabled')<p class="text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror

                                <div class="border-t border-slate-100 dark:border-slate-700/50 pt-6 space-y-4">
                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Store ID</label>
                                        <input type="text" name="sslcommerz_store_id" value="{{ old('sslcommerz_store_id', $settings['sslcommerz_store_id']) }}"
                                            class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm font-mono focus:ring-2 focus:ring-orange-500 dark:text-slate-200" placeholder="your store id">
                                        @error('sslcommerz_store_id')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Store Password</label>
                                        <input type="password" name="sslcommerz_store_passwd" value="{{ old('sslcommerz_store_passwd', $settings['sslcommerz_store_passwd']) }}"
                                            class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm font-mono focus:ring-2 focus:ring-orange-500 dark:text-slate-200" placeholder="••••••••">
                                        @error('sslcommerz_store_passwd')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                    </div>
                                    <label class="flex items-center gap-3 p-4 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer hover:border-orange-400 transition-all">
                                        <input type="checkbox" name="sslcommerz_sandbox" value="1" {{ ($settings['sslcommerz_sandbox'] ?? '1') === '1' ? 'checked' : '' }} class="rounded border-slate-300 dark:border-slate-600 dark:bg-slate-700 w-5 h-5 text-orange-600 focus:ring-orange-500">
                                        <span>
                                            <span class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Sandbox mode</span>
                                            <span class="block text-xs text-slate-500 dark:text-slate-400">Uncheck only after your live credentials are verified.</span>
                                        </span>
                                    </label>
                                </div>
                            </div>
                            <div class="px-6 pb-6 flex justify-end">
                                <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">Save SSLCommerz</button>
                            </div>
                        </div>
                    </div>
                </form>
                @endcan

                {{-- Accepted Payment Methods (collapsible) --}}
                @can('update_settings')
                <form method="POST" action="{{ route('admin.settings.payments.update') }}">
                    @csrf
                    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden">
                        <button type="button" @click="openPayment = !openPayment"
                            class="w-full flex items-center justify-between p-6 text-left">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v9a2 2 0 002 2z"></path></svg>
                                </span>
                                Accepted Payment Methods
                            </h3>
                            <svg :class="openPayment ? 'rotate-180' : ''" class="w-5 h-5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="openPayment" x-collapse>
                            <div class="px-6 pb-6 space-y-6">
                                <label class="flex items-center gap-3 p-4 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer hover:border-orange-400 transition-all">
                                    <input type="checkbox" name="payment_methods[]" value="cod" {{ in_array('cod', $activeMethods) ? 'checked' : '' }} class="rounded border-slate-300 dark:border-slate-600 dark:bg-slate-700 w-5 h-5 text-orange-600 focus:ring-orange-500">
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Cash on Delivery</span>
                                    </span>
                                </label>

                                <div class="border-t border-slate-100 dark:border-slate-700/50 pt-6">
                                    <h4 class="text-sm font-bold text-slate-700 dark:text-slate-200 mb-3">Cash on Delivery Charges</h4>
                                    <div class="grid sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-medium mb-1 dark:text-slate-400">Inside Dhaka ({{ $settings['currency'] ?? 'BDT' }})</label>
                                            <input type="number" name="cod_charge_inside" step="1" min="0" value="{{ old('cod_charge_inside', $settings['cod_charge_inside'] ?? 0) }}"
                                                class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                            @error('cod_charge_inside')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium mb-1 dark:text-slate-400">Outside Dhaka ({{ $settings['currency'] ?? 'BDT' }})</label>
                                            <input type="number" name="cod_charge_outside" step="1" min="0" value="{{ old('cod_charge_outside', $settings['cod_charge_outside'] ?? 0) }}"
                                                class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                            @error('cod_charge_outside')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="px-6 pb-6 flex justify-end">
                                <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">Save Payment Methods</button>
                            </div>
                        </div>
                    </div>
                </form>
                @endcan

                {{-- Free Delivery Settings (collapsible) --}}
                @can('update_settings')
                <form method="POST" action="{{ route('admin.settings.free-delivery.update') }}">
                    @csrf
                    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden">
                        <button type="button" @click="openFreeDelivery = !openFreeDelivery"
                            class="w-full flex items-center justify-between p-6 text-left">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                                </span>
                                Free Delivery Settings
                            </h3>
                            <svg :class="openFreeDelivery ? 'rotate-180' : ''" class="w-5 h-5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="openFreeDelivery" x-collapse>
                            <div class="px-6 pb-6 space-y-4">

                                {{-- Rule 1: Free delivery above minimum order amount --}}
                                <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700/50 bg-white dark:bg-slate-800/50">
                                    <div class="flex items-center justify-between mb-3">
                                        <div>
                                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Free Delivery Above Minimum Amount</label>
                                        </div>
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <input type="checkbox" name="free_delivery_rule1_enabled" value="1" {{ $settings['free_delivery_rule1_enabled'] ? 'checked' : '' }}
                                                class="w-5 h-5 rounded border-slate-300 dark:border-slate-600 dark:bg-slate-700 text-orange-600 focus:ring-orange-500">
                                        </label>
                                    </div>
                                    <div class="mt-3 flex gap-4">
                                        <div class="flex-1">
                                            <label class="block text-xs font-medium mb-1 dark:text-slate-400">Minimum Order Amount ({{ $settings['currency'] ?? 'BDT' }})</label>
                                            <input type="number" name="free_delivery_min_amount" step="1" min="0"
                                                value="{{ old('free_delivery_min_amount', $settings['free_delivery_min_amount'] ?? 0) }}"
                                                class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                            @error('free_delivery_min_amount')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                        </div>
                                    </div>
                                </div>

                                {{-- Rule 2: Free delivery within date range --}}
                                <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700/50 bg-white dark:bg-slate-800/50">
                                    <div class="flex items-center justify-between mb-3">
                                        <div>
                                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Free Delivery During Date Range</label>
                                        </div>
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <input type="checkbox" name="free_delivery_rule2_enabled" value="1" {{ $settings['free_delivery_rule2_enabled'] ? 'checked' : '' }}
                                                class="w-5 h-5 rounded border-slate-300 dark:border-slate-600 dark:bg-slate-700 text-orange-600 focus:ring-orange-500">
                                        </label>
                                    </div>
                                    <div class="mt-3 grid sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-medium mb-1 dark:text-slate-400">Start Date</label>
                                            <input type="date" name="free_delivery_start_date"
                                                value="{{ old('free_delivery_start_date', $settings['free_delivery_start_date'] ?? '') }}"
                                                class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                            @error('free_delivery_start_date')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium mb-1 dark:text-slate-400">End Date</label>
                                            <input type="date" name="free_delivery_end_date"
                                                value="{{ old('free_delivery_end_date', $settings['free_delivery_end_date'] ?? '') }}"
                                                class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                            @error('free_delivery_end_date')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="px-6 pb-6 flex justify-end">
                                <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">Save Free Delivery</button>
                            </div>
                        </div>
                    </div>
                </form>
                @endcan

            </div>

            {{-- Star Customer --}}
            @can('update_settings')
            <form x-show="activeTab === 'star'" x-cloak method="POST"
                action="{{ route('admin.settings.star-customer.update') }}" x-data="{ discountType: '{{ $settings['star_customer_discount_type'] ?? 'percentage' }}' }">
                @csrf
                <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-6">
                    <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-2 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                        </span>
                        Star Customer Rewards
                    </h3>

                    <label class="flex items-center gap-3 p-4 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer hover:border-orange-400 transition-all mb-6">
                        <input type="checkbox" name="star_customer_enabled" value="1" {{ $settings['star_customer_enabled'] ? 'checked' : '' }} class="rounded border-slate-300 dark:border-slate-600 dark:bg-slate-700 w-5 h-5 text-orange-600 focus:ring-orange-500">
                        <span>
                            <span class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Enable Star Customer rewards</span>
                        </span>
                    </label>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Monthly Spend Threshold ({{ $settings['currency'] ?? 'BDT' }})</label>
                            <input type="number" name="star_customer_threshold" step="1" min="0" required value="{{ old('star_customer_threshold', $settings['star_customer_threshold'] ?? 0) }}"
                                class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                            @error('star_customer_threshold')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Discount</label>
                            <div class="flex items-center gap-2">
                                <input type="number" name="star_customer_discount_value" step="1" min="0" required value="{{ old('star_customer_discount_value', $settings['star_customer_discount_value'] ?? 0) }}"
                                    class="flex-1 px-3 py-2 text-sm border border-slate-100 dark:border-slate-700/50 rounded-xl bg-slate-50 dark:bg-slate-800/60 dark:text-slate-200 focus:ring-2 focus:ring-orange-500/30 outline-none transition-all">
                                @error('star_customer_discount_value')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                <input type="hidden" name="star_customer_discount_type" :value="discountType">
                                @error('star_customer_discount_type')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                <div class="flex rounded-xl border border-slate-100 dark:border-slate-700/50 overflow-hidden shrink-0">
                                    <button type="button" @click="discountType = 'flat'"
                                        :class="discountType === 'flat' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 hover:bg-slate-100'"
                                        class="px-3 py-2 text-xs font-bold transition-all duration-200">৳</button>
                                    <button type="button" @click="discountType = 'percentage'"
                                        :class="discountType === 'percentage' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 hover:bg-slate-100'"
                                        class="px-3 py-2 text-xs font-bold transition-all duration-200">%</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-6 mt-6 border-t border-slate-100 dark:border-slate-700/50">
                        <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">Save Rewards</button>
                    </div>
                </div>
            </form>
            @endcan

            {{-- SMS Due Reminders --}}
            @php
                $smsOld = old();
                $smsSubmitted = $smsOld !== [];
                $smsEnabledInitial = $smsSubmitted ? ! empty($smsOld['sms_enabled']) : (bool) $settings['sms_enabled'];
                $smsFirstInitial = (int) ($smsOld['sms_first_reminder_days'] ?? $settings['sms_first_reminder_days']);
                $smsRepeatInitial = (int) ($smsOld['sms_repeat_days'] ?? $settings['sms_repeat_days']);
                $smsTemplateInitial = (string) ($smsOld['sms_template'] ?? $settings['sms_template']);
                $smsRateInitial = (string) ($smsOld['sms_rate_per_sms'] ?? $settings['sms_rate_per_sms']);
                $smsLowInitial = (int) ($smsOld['sms_low_balance_alert'] ?? $settings['sms_low_balance_alert']);
                $smsBalanceValue = $smsBalance['balance'];
                $smsRateNumber = (float) ($settings['sms_rate_per_sms'] !== '' ? $settings['sms_rate_per_sms'] : 0);
                $smsMessagesLeft = $smsBalanceValue !== null && $smsRateNumber > 0 ? (int) floor($smsBalanceValue / $smsRateNumber) : null;
            @endphp
            @can('update_settings')
            <div x-show="activeTab === 'sms'" x-cloak
                 x-data="{
                     template: '',
                     shopName: '',
                     get preview() {
                         return (this.template || '')
                             .replaceAll('{customer_name}', 'Rahim Uddin')
                             .replaceAll('{shop_name}', this.shopName)
                             .replaceAll('{total_due}', '1,500');
                     },
                     get chars() { return Array.from(this.preview).length; },
                     get isGsm() { return /^[\x0A\x20-\x7E]*$/.test(this.preview); },
                     get segments() {
                         var n = this.chars;
                         if (this.isGsm) { return n <= 160 ? 1 : Math.ceil(n / 153); }
                         return n <= 70 ? 1 : Math.ceil(n / 67);
                     },
                 }"
                 x-init="template = $refs.tpl.value; shopName = $el.dataset.shop"
                 data-shop="{{ \App\Models\Setting::get('site_name', config('app.name')) }}"
                 class="space-y-6">

                {{-- Reminder settings --}}
                <form method="POST" action="{{ route('admin.settings.sms.update') }}">
                    @csrf
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50 p-6">
                        <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-2 flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                            </span>
                            SMS Due Reminders
                        </h3>
                        <p class="text-xs text-slate-400 mb-6">Automatic SMS to customers who still have an outstanding due balance.</p>

                        <label class="flex items-center gap-3 p-4 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer hover:border-orange-400 transition-all mb-6">
                            <input type="checkbox" name="sms_enabled" value="1" {{ $smsEnabledInitial ? 'checked' : '' }} class="rounded border-slate-300 dark:border-slate-600 dark:bg-slate-700 w-5 h-5 text-orange-600 focus:ring-orange-500">
                            <span>
                                <span class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Enable due reminders</span>
                                <span class="block text-xs text-slate-400 mt-0.5">When off, the scheduler skips everyone even if it runs on time.</span>
                            </span>
                        </label>

                        <div class="space-y-4">
                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="sms_first_days" class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">First reminder</label>
                                    <select id="sms_first_days" name="sms_first_reminder_days"
                                        class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                        @foreach ([7, 15, 30] as $days)
                                            <option value="{{ $days }}" @selected($smsFirstInitial === $days)>Remind {{ $days }} days after due date</option>
                                        @endforeach
                                    </select>
                                    @error('sms_first_reminder_days')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="sms_repeat_days" class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Remind again every</label>
                                    <select id="sms_repeat_days" name="sms_repeat_days"
                                        class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                        @foreach ([7, 15, 30] as $days)
                                            <option value="{{ $days }}" @selected($smsRepeatInitial === $days)>Every {{ $days }} days</option>
                                        @endforeach
                                    </select>
                                    @error('sms_repeat_days')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div>
                                <label for="sms_template" class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Message template</label>
                                <textarea id="sms_template" name="sms_template" x-ref="tpl" @input="template = $event.target.value" rows="3" maxlength="1000"
                                    class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">{{ $smsTemplateInitial }}</textarea>
                                <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                                    <span class="text-slate-400"><span x-text="chars"></span> characters · <span x-text="segments"></span> SMS segment<span x-show="segments > 1">s</span></span>
                                    <span x-show="!isGsm" class="font-semibold text-amber-600 dark:text-amber-400">Non-GSM characters found — sends as Unicode (may cost extra)</span>
                                    <span x-show="chars > 160" class="font-semibold text-amber-600 dark:text-amber-400">Over one segment — long messages may be split by the gateway</span>
                                </div>
                                <p class="mt-1.5 text-[11px] text-slate-400">Placeholders: {customer_name}, {shop_name}, {total_due}</p>
                                @error('sms_template')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                            </div>

                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="sms_rate" class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">SMS rate (৳ per SMS)</label>
                                    <input id="sms_rate" type="number" name="sms_rate_per_sms" step="0.01" min="0" value="{{ $smsRateInitial }}" placeholder="e.g. 0.60"
                                        class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                    @error('sms_rate_per_sms')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="sms_low_balance" class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Low balance alert (৳)</label>
                                    <input id="sms_low_balance" type="number" name="sms_low_balance_alert" step="1" min="0" value="{{ $smsLowInitial }}"
                                        class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                    @error('sms_low_balance_alert')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            {{-- How it behaves --}}
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/50 p-4">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2.5">How reminders work</p>
                                <div class="grid sm:grid-cols-2 gap-x-6 gap-y-2 text-xs text-slate-500 dark:text-slate-400">
                                    <div class="flex gap-2"><span class="font-bold text-slate-600 dark:text-slate-300 w-24 shrink-0">First send</span><span>Customer's due is at least {{ $smsFirstInitial }} days old and still unpaid</span></div>
                                    <div class="flex gap-2"><span class="font-bold text-slate-600 dark:text-slate-300 w-24 shrink-0">Repeat</span><span>Every {{ $smsRepeatInitial }} days while the due remains</span></div>
                                    <div class="flex gap-2"><span class="font-bold text-slate-600 dark:text-slate-300 w-24 shrink-0">Stop</span><span>As soon as the customer's due balance reaches zero</span></div>
                                    <div class="flex gap-2"><span class="font-bold text-slate-600 dark:text-slate-300 w-24 shrink-0">No phone</span><span>Customers without a valid number are skipped</span></div>
                                    <div class="flex gap-2"><span class="font-bold text-slate-600 dark:text-slate-300 w-24 shrink-0">Failures</span><span>Logged and retried next run after the repeat gap</span></div>
                                    <div class="flex gap-2"><span class="font-bold text-slate-600 dark:text-slate-300 w-24 shrink-0">Low balance</span><span>Run stops when balance falls below your alert value</span></div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-6 mt-6 border-t border-slate-100 dark:border-slate-700/50">
                            <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">Save Reminder Settings</button>
                        </div>
                    </div>
                </form>

                {{-- Gateway, balance & test --}}
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 dark:bg-[#1C2434] dark:border-slate-700/50 p-6">
                    <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-4 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        </span>
                        Gateway &amp; Balance
                    </h3>

                    @if($smsGateway['driver'] === 'log')
                        <div class="rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-4 mb-4">
                            <p class="text-sm font-bold text-amber-700 dark:text-amber-400">Test mode (log driver)</p>
                            <p class="text-xs text-amber-600 dark:text-amber-400/80 mt-0.5">No real SMS are being sent. Set SMS_DRIVER and your API credentials in .env to go live.</p>
                        </div>
                    @elseif(! $smsGateway['configured'])
                        <div class="rounded-xl border border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 p-4 mb-4">
                            <p class="text-sm font-bold text-red-600 dark:text-red-400">Gateway not configured</p>
                            <p class="text-xs text-red-500 dark:text-red-400/80 mt-0.5">Driver "{{ $smsGateway['driver'] }}" is selected but its API key is missing from .env.</p>
                        </div>
                    @endif

                    @if($smsBalanceValue !== null)
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/50 p-4 mb-4 flex flex-wrap items-center gap-x-6 gap-y-2">
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Balance</p>
                                <p class="text-xl font-bold text-slate-700 dark:text-slate-200">৳{{ number_format($smsBalanceValue, 2) }}
                                    @if($smsBalance['test_mode'])<span class="ml-1 align-middle text-[10px] font-bold uppercase tracking-widest text-amber-600 dark:text-amber-400">test</span>@endif
                                </p>
                            </div>
                            @if($smsMessagesLeft !== null)
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Messages left</p>
                                    <p class="text-xl font-bold text-slate-700 dark:text-slate-200">≈ {{ number_format($smsMessagesLeft) }}</p>
                                </div>
                            @endif
                            @if($smsBalanceCheckedAt)
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Checked</p>
                                    <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">{{ \Illuminate\Support\Carbon::parse($smsBalanceCheckedAt)->format('d M Y, h:i A') }}</p>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($smsMessagesLeft !== null && $smsMessagesLeft < $smsLowInitial)
                        <div class="rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-4 mb-4">
                            <p class="text-sm font-bold text-amber-700 dark:text-amber-400">Low balance</p>
                            <p class="text-xs text-amber-600 dark:text-amber-400/80 mt-0.5">About {{ number_format($smsMessagesLeft) }} messages left — below your alert value of ৳{{ number_format($smsLowInitial) }}.</p>
                        </div>
                    @endif

                    @error('sms_balance')<p class="mb-4 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror

                    <div class="flex flex-wrap items-end gap-3">
                        <form method="POST" action="{{ route('admin.settings.sms.balance') }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                Refresh balance
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.settings.sms.test') }}" class="flex items-center gap-2">
                            @csrf
                            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="01712345678" maxlength="30" autocomplete="off"
                                class="w-44 bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                            <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white transition-all">Send test SMS</button>
                        </form>
                    </div>
                    @error('phone')<p class="mt-2 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                    @error('sms_test')<p class="mt-2 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                    <p class="mt-3 text-[11px] text-slate-400">Test SMS is limited to 3 sends per minute and only works for super admins.</p>
                </div>
            </div>
            @endcan

            {{-- Homepage --}}
            <div x-show="activeTab === 'slider'" x-cloak x-data="{ openSocial: true }" class="space-y-6">

                {{-- Slider Banners --}}
                <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden" x-data="bannerManager()">
                    <div class="flex items-center justify-between p-6">
                        <h3 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            </span>
                            Slider Banners
                        </h3>
                        <button type="button" @click="openAdd()"
                            class="inline-flex items-center gap-1.5 text-sm font-semibold text-orange-600 hover:underline">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            Add Banner
                        </button>
                    </div>
                    <div class="px-6 pb-6">
                            <div class="grid sm:grid-cols-2 gap-4">
                        @forelse ($banners as $banner)
                            <div class="border border-slate-200 dark:border-slate-700 rounded-xl p-4 flex gap-4">
                                <div class="w-24 h-16 rounded-lg overflow-hidden bg-slate-100 dark:bg-slate-800 shrink-0 flex items-center justify-center">
                                    @if ($banner['preview'])
                                        <img src="{{ $banner['preview'] }}" alt="{{ $banner['name'] ?? '' }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-[10px] text-slate-400">No image</span>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-neutral-500 dark:text-slate-400 uppercase tracking-widest">Banner</p>
                                    <p class="text-sm font-semibold text-slate-800 dark:text-white truncate" title="{{ $banner['name'] ?? '' }}">{{ $banner['name'] ?: 'Untitled' }}</p>
                                    <p class="text-xs text-slate-400 truncate">{{ $banner['url'] ?: 'No link set' }}</p>
                                    <div class="flex items-center gap-3 mt-2">
                                        <button type="button" @click="editBanner({{ json_encode($banner) }})" class="text-xs font-semibold text-orange-600 hover:underline">Edit</button>
                                        @can('update_settings')
                                        <form method="POST" action="{{ route('admin.settings.banners.destroy', $banner['id']) }}" onsubmit="return confirm('Remove this banner?');" style="display:contents">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-red-500 hover:text-red-600 hover:underline">Remove</button>
                                        </form>
                                        @endcan
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400 dark:text-slate-500 col-span-full">No banners yet. Click “Add Banner” to create one.</p>
                        @endforelse
                            </div>
                        </div>

                    {{-- Banner modal --}}
                <div x-show="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="modalOpen = false">
                    @can('update_settings')
                    <form :action="formAction" method="POST" enctype="multipart/form-data" @click.stop
                        class="bg-white dark:bg-[#1C2434] border border-slate-200 dark:border-slate-700/50 rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-xl">
                        @csrf
                        <input type="hidden" name="_method" :value="formMethod">
                        <div class="flex items-center justify-between p-6 border-b border-slate-100 dark:border-slate-700/50">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white" x-text="editingId ? 'Edit Banner' : 'Add Banner'"></h3>
                            <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>
                        <div class="p-6 space-y-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Banner Name</label>
                                <input type="text" name="name" x-model="draft.name" required maxlength="120" placeholder="e.g. Summer Sale"
                                    class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                @error('name')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                <p class="text-[11px] text-slate-400 mt-1">For your reference only — not shown on storefront.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Image</label>
                                <input type="hidden" name="image_media_id" :value="draft.media_id">
                                <div class="flex items-center gap-3 mb-3">
                                    <img x-show="draft.preview" :src="draft.preview" class="w-24 h-16 object-cover rounded-xl border border-neutral-200 dark:border-slate-700">
                                    <span x-show="!draft.preview" class="text-xs text-slate-400">No image selected yet.</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-3">
                                    <button type="button"
                                        @click="window.openMediaPicker({ onSelect: (item) => { draft.media_id = item.id; draft.preview = item.url; } })"
                                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-orange-300 dark:border-orange-700 bg-orange-50/50 dark:bg-orange-900/10 text-xs font-bold text-orange-600 dark:text-orange-400 hover:bg-orange-100/70 dark:hover:bg-orange-900/25 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        Select from Media
                                    </button>
                                    <p class="text-[11px] text-orange-500 font-semibold">Required: 1920 x 800 px (2.4:1 ratio, WebP/JPG).</p>
                                </div>
                                @error('image')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Redirect URL</label>
                                <input type="url" name="url" x-model="draft.url" maxlength="255" placeholder="https://example.com/offer"
                                    class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                @error('url')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-3 p-6 border-t border-slate-100 dark:border-slate-700/50">
                            <button type="button" @click="modalOpen = false" class="text-sm font-semibold text-slate-500 hover:text-slate-700 dark:text-slate-400 px-4 py-2">Cancel</button>
                            <button type="submit" x-text="editingId ? 'Update Banner' : 'Save Banner'" class="bg-orange-500 hover:bg-orange-600 text-white px-5 py-2 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">Save Banner</button>
                        </div>
                    </form>
                    @endcan
                </div>

                </div>

                {{-- Today's Deal --}}
                <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden">
                    <div class="flex items-center justify-between p-6">
                        <h3 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M3 11l9-7 9 7v9a2 2 0 01-2 2h-4v-6H9v6H5a2 2 0 01-2-2v-9z"></path></svg>
                            </span>
                            Today's Deal
                        </h3>
                        @if ($todaysDealBanner)
                            @can('update_settings')
                            <form method="POST" action="{{ route('admin.settings.todays-deal.destroy') }}" onsubmit="return confirm('Remove the Today\'s Deal banner?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-sm font-semibold text-red-500 hover:text-red-600 px-3 py-2">Remove</button>
                            </form>
                            @endcan
                        @endif
                    </div>
                    @can('update_settings')
                    <form method="POST" action="{{ route('admin.settings.todays-deal.update') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="px-6 pb-6 space-y-4">
                                <label class="flex items-center gap-3 p-4 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer hover:border-orange-400 transition-all">
                                    <input type="checkbox" name="active" value="1" {{ ($todaysDealBanner['active'] ?? false) ? 'checked' : '' }}
                                        class="rounded border-slate-300 dark:border-slate-600 dark:bg-slate-700 w-5 h-5 text-orange-600 focus:ring-orange-500">
                                    <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">Enable Today's Deal</span>
                                </label>

                                @if ($todaysDealBanner)
                                    <div class="rounded-xl overflow-hidden border border-slate-100 dark:border-slate-700/50">
                                        <img src="{{ $todaysDealBanner['preview'] }}" alt="Today's Deal banner" class="w-full h-48 object-cover">
                                    </div>
                                @endif

                                <div x-data="{ selectedMediaId: '', selectedPreview: '' }">
                                    <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Banner Image</label>
                                    <input type="hidden" name="image_media_id" :value="selectedMediaId">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <button type="button"
                                            @click="window.openMediaPicker({ onSelect: (item) => { selectedMediaId = item.id; selectedPreview = item.url; } })"
                                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-orange-300 dark:border-orange-700 bg-orange-50/50 dark:bg-orange-900/10 text-xs font-bold text-orange-600 dark:text-orange-400 hover:bg-orange-100/70 dark:hover:bg-orange-900/25 transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            Select from Media
                                        </button>
                                        <p class="text-[11px] text-orange-500 font-medium">Recommended: 1200 x 400 px (landscape, WebP/JPG)</p>
                                    </div>
                                    <template x-if="selectedPreview">
                                        <div class="mt-3 rounded-xl overflow-hidden border border-orange-300">
                                            <img :src="selectedPreview" alt="Selected deal banner" class="w-full h-36 object-cover">
                                        </div>
                                    </template>
                                    @error('image')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Redirect URL (optional)</label>
                                    <input type="url" name="link" value="{{ old('link', $todaysDealBanner['link'] ?? '') }}" maxlength="255" placeholder="https://example.com/deal"
                                        class="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                    @error('link')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <div class="px-6 pb-6 flex justify-end">
                                <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">
                                    {{ $todaysDealBanner ? 'Update Deal' : 'Save Deal' }}
                                </button>
                            </div>
                        </form>
                        @endcan
                </div>

                {{-- Social Media Links --}}
                @can('update_settings')
                <form method="POST" action="{{ route('admin.settings.social-media.update') }}">
                    @csrf
                    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 overflow-hidden">
                        <button type="button" @click="openSocial = !openSocial"
                            class="w-full flex items-center justify-between p-6 text-left">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                                </span>
                                Social Media Links
                            </h3>
                            <svg :class="openSocial ? 'rotate-180' : ''" class="w-5 h-5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="openSocial" x-collapse>
                            <div class="px-6 pb-6 space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5">Facebook</label>
                                        <input type="url" name="social_facebook" value="{{ $settings['social_facebook'] }}" maxlength="255" placeholder="https://facebook.com/your-page"
                                            class="w-full px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                                        @error('social_facebook')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5">Instagram</label>
                                        <input type="url" name="social_instagram" value="{{ $settings['social_instagram'] }}" maxlength="255" placeholder="https://instagram.com/your-page"
                                            class="w-full px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                                        @error('social_instagram')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5">YouTube</label>
                                        <input type="url" name="social_youtube" value="{{ $settings['social_youtube'] }}" maxlength="255" placeholder="https://youtube.com/@your-channel"
                                            class="w-full px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                                        @error('social_youtube')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5">TikTok</label>
                                        <input type="url" name="social_tiktok" value="{{ $settings['social_tiktok'] }}" maxlength="255" placeholder="https://tiktok.com/@your-handle"
                                            class="w-full px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                                        @error('social_tiktok')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5">Twitter / X</label>
                                        <input type="url" name="social_twitter" value="{{ $settings['social_twitter'] }}" maxlength="255" placeholder="https://x.com/your-handle"
                                            class="w-full px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                                        @error('social_twitter')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                    </div>
                                </div>
                            </div>
                            <div class="px-6 pb-6 flex justify-end">
                                <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">Save Social Links</button>
                            </div>
                        </div>
                    </div>
                </form>

                {{-- Frontend Colors --}}
                <form method="POST" action="{{ route('admin.settings.theme-colors.update') }}"
                    x-data="{
                        bgColor: '{{ old('frontend_bg_color', $settings['frontend_bg_color']) }}',
                        textColor: '{{ old('frontend_text_color', $settings['frontend_text_color']) }}',
                        topbarBg: '{{ old('topbar_bg_color', $settings['topbar_bg_color']) }}',
                        topbarText: '{{ old('topbar_text_color', $settings['topbar_text_color']) }}',
                        navbarBg: '{{ old('navbar_bg_color', $settings['navbar_bg_color']) }}',
                        navbarText: '{{ old('navbar_text_color', $settings['navbar_text_color']) }}',
                        footerBg: '{{ old('footer_bg_color', $settings['footer_bg_color']) }}',
                        footerText: '{{ old('footer_text_color', $settings['footer_text_color']) }}',
                        primaryBrand: '{{ old('primary_brand_color', $settings['primary_brand_color']) }}',
                        buttonHover: '{{ old('button_hover_color', $settings['button_hover_color']) }}',
                        secondaryCardBg: '{{ old('secondary_card_bg', $settings['secondary_card_bg']) }}',
                        previewHover: false,
                        resetAll() {
                            this.bgColor = '#fbf7f0';
                            this.textColor = '#0f3329';
                            this.topbarBg = '#0f3329';
                            this.topbarText = '#dcebe4';
                            this.navbarBg = '#0b2620';
                            this.navbarText = '#ffffff';
                            this.footerBg = '#0b2620';
                            this.footerText = '#dcebe4';
                            this.primaryBrand = '#E60000';
                            this.buttonHover = '#B80000';
                            this.secondaryCardBg = '#F2EFE9';
                        }
                    }">
                    @csrf
                    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"></path></svg>
                                </span>
                                Frontend Colors
                            </h3>
                            <button type="button" @click="resetAll()"
                                class="text-xs font-semibold text-slate-500 hover:text-orange-600 dark:text-slate-400 dark:hover:text-orange-400 transition">
                                Reset to Default
                            </button>
                        </div>

                        <div class="space-y-6">
                            @php
                                $colorGroups = [
                                    ['title' => 'Page Body', 'bgName' => 'frontend_bg_color', 'bgModel' => 'bgColor', 'textName' => 'frontend_text_color', 'textModel' => 'textColor'],
                                    ['title' => 'Top Bar', 'bgName' => 'topbar_bg_color', 'bgModel' => 'topbarBg', 'textName' => 'topbar_text_color', 'textModel' => 'topbarText'],
                                    ['title' => 'Navigation Bar', 'bgName' => 'navbar_bg_color', 'bgModel' => 'navbarBg', 'textName' => 'navbar_text_color', 'textModel' => 'navbarText'],
                                    ['title' => 'Footer', 'bgName' => 'footer_bg_color', 'bgModel' => 'footerBg', 'textName' => 'footer_text_color', 'textModel' => 'footerText'],
                                ];
                            @endphp

                            @foreach ($colorGroups as $group)
                                <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-700/60 bg-slate-50/50 dark:bg-slate-800/20">
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-3">{{ $group['title'] }}</p>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Background Color</label>
                                            <div class="flex items-center gap-3">
                                                <input type="color" x-model="{{ $group['bgModel'] }}"
                                                    class="h-10 w-12 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent cursor-pointer p-1">
                                                <input type="text" name="{{ $group['bgName'] }}" x-model="{{ $group['bgModel'] }}" maxlength="7"
                                                    class="flex-1 px-3.5 py-2 text-sm font-mono border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                                            </div>
                                            @error($group['bgName'])<p class="mt-1 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Text Color</label>
                                            <div class="flex items-center gap-3">
                                                <input type="color" x-model="{{ $group['textModel'] }}"
                                                    class="h-10 w-12 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent cursor-pointer p-1">
                                                <input type="text" name="{{ $group['textName'] }}" x-model="{{ $group['textModel'] }}" maxlength="7"
                                                    class="flex-1 px-3.5 py-2 text-sm font-mono border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                                            </div>
                                            @error($group['textName'])<p class="mt-1 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            {{-- Brand, Button Hover & Card Background --}}
                            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-700/60 bg-slate-50/50 dark:bg-slate-800/20">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-3">Brand, Buttons &amp; Cards</p>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Primary Brand / Accent Color</label>
                                        <div class="flex items-center gap-3">
                                            <input type="color" x-model="primaryBrand"
                                                class="h-10 w-12 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent cursor-pointer p-1">
                                            <input type="text" name="primary_brand_color" x-model="primaryBrand" maxlength="7" placeholder="#E60000"
                                                class="flex-1 min-w-0 px-3.5 py-2 text-sm font-mono border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                                        </div>
                                        @error('primary_brand_color')<p class="mt-1 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Button Hover Color</label>
                                        <div class="flex items-center gap-3">
                                            <input type="color" x-model="buttonHover"
                                                class="h-10 w-12 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent cursor-pointer p-1">
                                            <input type="text" name="button_hover_color" x-model="buttonHover" maxlength="7" placeholder="#B80000"
                                                class="flex-1 min-w-0 px-3.5 py-2 text-sm font-mono border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                                        </div>
                                        @error('button_hover_color')<p class="mt-1 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Secondary / Card Background</label>
                                        <div class="flex items-center gap-3">
                                            <input type="color" x-model="secondaryCardBg"
                                                class="h-10 w-12 rounded-xl border border-slate-200 dark:border-slate-700 bg-transparent cursor-pointer p-1">
                                            <input type="text" name="secondary_card_bg" x-model="secondaryCardBg" maxlength="7" placeholder="#F2EFE9"
                                                class="flex-1 min-w-0 px-3.5 py-2 text-sm font-mono border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                                        </div>
                                        @error('secondary_card_bg')<p class="mt-1 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Live Preview --}}
                        <div class="mt-5 rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden text-xs">
                            <div class="px-4 py-2 font-medium flex justify-between" :style="`background-color: ${topbarBg}; color: ${topbarText};`">
                                <span>Top Bar Preview</span>
                                <span>My Account</span>
                            </div>
                            <div class="px-4 py-2.5 font-semibold flex gap-4" :style="`background-color: ${navbarBg}; color: ${navbarText};`">
                                <span>Home</span>
                                <span>All Products</span>
                                <span>Categories</span>
                            </div>
                            <div class="px-4 py-4 flex flex-wrap items-center justify-between gap-4" :style="`background-color: ${bgColor}; color: ${textColor};`">
                                <div>
                                    <p class="font-bold text-sm">{{ $settings['site_name'] ?: 'My Store' }} — Body Preview</p>
                                    <p class="opacity-85 mt-0.5">Storefront background and text color preview.</p>
                                </div>
                                <div class="p-3 rounded-xl flex items-center gap-3 shadow-sm" :style="`background-color: ${secondaryCardBg};`">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold text-white" :style="`background-color: ${primaryBrand};`">20% OFF</span>
                                    <span class="font-semibold">Sample Card</span>
                                    <button type="button"
                                        @mouseenter="previewHover = true" @mouseleave="previewHover = false"
                                        :style="`background-color: ${previewHover ? buttonHover : primaryBrand};`"
                                        class="px-3 py-1.5 rounded-lg text-white font-semibold transition-colors">
                                        Add to Cart
                                    </button>
                                </div>
                            </div>
                            <div class="px-4 py-3 font-medium" :style="`background-color: ${footerBg}; color: ${footerText};`">
                                Footer Preview — &copy; {{ date('Y') }} {{ $settings['site_name'] ?: 'My Store' }}
                            </div>
                        </div>

                        <div class="mt-6 flex justify-end">
                            <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">Save Colors</button>
                        </div>
                    </div>
                </form>
                @endcan

            </div>

            {{-- Chat (WhatsApp & Facebook Messenger) --}}
            @can('update_settings')
            <form x-show="activeTab === 'chat'" x-cloak method="POST" action="{{ route('admin.settings.chat.update') }}"
                x-data="{
                    waEnabled: {{ old('whatsapp_chat_enabled', $settings['whatsapp_chat_enabled']) ? 'true' : 'false' }},
                    msngrEnabled: {{ old('messenger_chat_enabled', $settings['messenger_chat_enabled']) ? 'true' : 'false' }}
                }" class="space-y-6">
                @csrf

                {{-- WhatsApp Chat --}}
                <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-6">
                    <div class="flex items-center justify-between gap-4 mb-6">
                        <div class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.375c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.438 1.344-2 1.422-.516.078-1.172.109-1.891-.125-.438-.141-1-.328-1.719-.641-3.016-1.297-4.984-4.328-5.141-4.531-.141-.203-1.234-1.641-1.234-3.125s.781-2.219 1.063-2.516c.281-.297.609-.375.813-.375h.594c.188 0 .438-.078.688.531.25.609.859 2.094.938 2.25.078.156.125.344.031.547-.094.203-.141.328-.297.5-.141.172-.313.391-.438.516-.141.141-.297.297-.125.594.172.297.766 1.266 1.641 2.047 1.125 1 2.078 1.313 2.375 1.469.297.141.469.125.641-.078.172-.203.75-.875.953-1.172.203-.297.406-.25.672-.156.266.094 1.719.813 2.016.953.297.156.484.219.563.344.078.125.078.734-.172 1.438z"/></svg>
                            </span>
                            <div>
                                <h3 class="text-lg font-bold text-slate-800 dark:text-white">WhatsApp Chat</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Show a floating WhatsApp button on your storefront.</p>
                            </div>
                        </div>

                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="whatsapp_chat_enabled" value="0">
                            <input type="checkbox" name="whatsapp_chat_enabled" value="1" x-model="waEnabled" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-emerald-500/30 rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-emerald-500"></div>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6" x-show="waEnabled" x-cloak>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">WhatsApp Number</label>
                            <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $settings['whatsapp_number']) }}" maxlength="30" placeholder="01712345678 or +8801712345678"
                                class="w-full px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                            @error('whatsapp_number')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                            <p class="text-[11px] text-slate-400 mt-1">Bangladeshi numbers like 017XXXXXXXX automatically get +88.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Default Greeting Message (Optional)</label>
                            <input type="text" name="whatsapp_message" value="{{ old('whatsapp_message', $settings['whatsapp_message']) }}" maxlength="255" placeholder="Hello, I would like to know more about your products."
                                class="w-full px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                            @error('whatsapp_message')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                {{-- Facebook Messenger Chat --}}
                <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-6">
                    <div class="flex items-center justify-between gap-4 mb-6">
                        <div class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.477 2 2 6.145 2 11.258c0 2.912 1.454 5.512 3.727 7.211V22l3.405-1.869c.909.252 1.872.387 2.868.387 5.523 0 10-4.145 10-9.26C22 6.145 17.523 2 12 2zm1.003 12.466l-2.548-2.718-4.97 2.718 5.467-5.802 2.61 2.718 4.908-2.718-5.467 5.802z"/></svg>
                            </span>
                            <div>
                                <h3 class="text-lg font-bold text-slate-800 dark:text-white">Facebook Messenger</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Let customers message your Facebook Page via m.me.</p>
                            </div>
                        </div>

                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="messenger_chat_enabled" value="0">
                            <input type="checkbox" name="messenger_chat_enabled" value="1" x-model="msngrEnabled" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-blue-500/30 rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-blue-600"></div>
                        </label>
                    </div>

                    <div x-show="msngrEnabled" x-cloak>
                        <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Facebook Page Username or ID</label>
                        <input type="text" name="messenger_username" value="{{ old('messenger_username', $settings['messenger_username']) }}" maxlength="150" placeholder="reliancedoorfurniture (or https://m.me/reliancedoorfurniture)"
                            class="w-full px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                        @error('messenger_username')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                        <p class="text-[11px] text-slate-400 mt-1">Opens https://m.me/your-page-username when customers click the Messenger button.</p>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">Save Chat Settings</button>
                </div>
            </form>
            @endcan

            {{-- Facebook Reels Integration --}}
            @can('update_settings')
            <div x-show="activeTab === 'reels'" x-cloak class="space-y-6"
                x-data="{ reelsEnabled: {{ old('enable_fb_reels', $settings['enable_fb_reels']) ? 'true' : 'false' }}, showToken: false }">
                <form method="POST" action="{{ route('admin.settings.fb-reels.update') }}">
                    @csrf
                    <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-6 space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                </span>
                                <div>
                                    <h3 class="text-lg font-bold text-slate-800 dark:text-white">Facebook Reels Integration</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Auto-sync reels &amp; videos from your Facebook Page (cached for 6 hours).</p>
                                </div>
                            </div>

                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="hidden" name="enable_fb_reels" value="0">
                                <input type="checkbox" name="enable_fb_reels" value="1" x-model="reelsEnabled" class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-blue-500/30 rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-blue-600"></div>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Facebook Page ID</label>
                                <input type="text" name="fb_page_id" value="{{ old('fb_page_id', $settings['fb_page_id']) }}" maxlength="100" placeholder="e.g. 102938475612345"
                                    class="w-full px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                                @error('fb_page_id')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Reels Display Limit</label>
                                <input type="number" name="fb_reels_limit" value="{{ old('fb_reels_limit', $settings['fb_reels_limit']) }}" min="1" max="24"
                                    class="w-full px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                                @error('fb_reels_limit')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold uppercase tracking-widest mb-2 text-slate-500 dark:text-slate-400">Page Access Token</label>
                                <div class="relative">
                                    <input :type="showToken ? 'text' : 'password'" name="fb_page_access_token" value="{{ old('fb_page_access_token', $settings['fb_page_access_token']) }}" maxlength="1000" placeholder="EAABsbCS1iHgBA..."
                                        class="w-full pl-4 pr-20 py-2.5 text-sm font-mono border border-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 rounded-xl focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition">
                                    <button type="button" @click="showToken = !showToken"
                                        class="absolute inset-y-0 right-3 text-xs font-semibold text-slate-500 hover:text-orange-600">
                                        <span x-text="showToken ? 'Hide' : 'Show'"></span>
                                    </button>
                                </div>
                                @error('fb_page_access_token')<p class="mt-1.5 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror
                                <p class="text-[11px] text-slate-400 mt-1.5">Recommended: Use a Never-Expiring System User / Page Access Token with <code>pages_read_engagement</code> permission.</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100 dark:border-slate-700/50">
                            <button type="submit" form="sync-fb-reels-form"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                Sync / Clear Cache
                            </button>

                            <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">
                                Save Reels Settings
                            </button>
                        </div>
                    </div>
                </form>

                <form id="sync-fb-reels-form" method="POST" action="{{ route('admin.settings.fb-reels.sync') }}" class="hidden">
                    @csrf
                </form>
            </div>
            @endcan

            {{-- Help & Support --}}
            @can('update_settings')
            <form x-show="activeTab === 'help'" x-cloak method="POST"
                action="{{ route('admin.settings.help-faq.update') }}"
                x-data='{ faqs: @json($settings["help_faqs"] ?? []) }'>
                @csrf
                <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-6">
                    <div class="flex items-start justify-between gap-4 mb-6">
                        <div>
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </span>
                                Help &amp; Support — FAQ
                            </h3>
                            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">These questions appear on the public <a href="{{ route('pages.help-support') }}" target="_blank" class="text-orange-600 hover:underline font-semibold">Help &amp; Support page</a>. Contact details on that page load automatically from Branding settings.</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <template x-for="(faq, index) in faqs" :key="index">
                            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700/50 bg-slate-50 dark:bg-slate-800/40 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold uppercase tracking-widest text-slate-400" x-text="'Question ' + (index + 1)"></span>
                                    <button type="button" @click="faqs.splice(index, 1)" :disabled="faqs.length === 1"
                                        class="text-xs font-semibold text-red-500 hover:text-red-600 disabled:opacity-40 disabled:cursor-not-allowed">Remove</button>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium mb-1 dark:text-slate-400">Question *</label>
                                    <input type="text" :name="`help_faqs[${index}][q]`" x-model="faq.q" required maxlength="200"
                                        placeholder="e.g. How long does delivery take?"
                                        class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium mb-1 dark:text-slate-400">Answer *</label>
                                    <textarea :name="`help_faqs[${index}][a]`" x-model="faq.a" required maxlength="2000" rows="3"
                                        placeholder="Write the answer shown to customers…"
                                        class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-orange-500 dark:text-slate-200 resize-none"></textarea>
                                </div>
                            </div>
                        </template>

                        <button type="button" @click="faqs.push({ q: '', a: '' })"
                            class="inline-flex items-center gap-1.5 text-sm font-semibold text-orange-600 hover:underline">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            Add Question
                        </button>
                    </div>

                    @error('help_faqs')<p class="mt-3 text-xs font-medium text-red-500" role="alert">{{ $message }}</p>@enderror

                    <div class="flex justify-end pt-6 mt-6 border-t border-slate-100 dark:border-slate-700/50">
                        <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-500/20 transition-all">Save FAQ</button>
                    </div>
                </div>
            </form>
            @endcan


            @can('view_staff_roles')
            {{-- Roles & Permissions --}}
            <div x-show="activeTab === 'roles'" x-cloak>
                <div class="bg-white dark:bg-[#1C2434] rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700/50 p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                            </span>
                            Roles &amp; Permissions
                        </h3>
                        @can('add_staff_role')
                        <a href="{{ route('admin.roles.create') }}"
                            class="inline-flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-orange-600 to-orange-500 text-white text-sm font-semibold rounded-xl shadow-lg shadow-orange-500/25 hover:shadow-orange-500/40 hover:from-orange-700 hover:to-orange-600 transition-all duration-200">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                            <span>Add Role</span>
                        </a>
                        @endcan
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-100 dark:border-slate-700/50">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 uppercase text-xs">
                                <tr>
                                    <th class="text-left font-semibold px-5 py-3">Role</th>
                                    <th class="text-left font-semibold px-5 py-3">Permissions</th>
                                    <th class="text-right font-semibold px-5 py-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700/50">
                                @forelse ($roles as $role)
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                        <td class="px-5 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $role->name }}</td>
                                        <td class="px-5 py-3 text-slate-500 dark:text-slate-400">{{ $role->permissions->count() }}</td>
                                        <td class="px-5 py-3">
                                            <div class="flex items-center justify-end gap-2">
                                                @can('edit_staff_role')
                                                <a href="{{ route('admin.roles.edit', $role) }}"
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-700 dark:text-slate-200 dark:hover:bg-slate-600 transition-colors">Edit</a>
                                                @endcan
                                                @can('delete_staff_role')
                                                <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" onsubmit="return confirm('Delete this role?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-900/30 dark:text-red-400 dark:hover:bg-red-900/50 transition-colors">Delete</button>
                                                </form>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-5 py-10 text-center text-slate-400 dark:text-slate-500">No roles yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endcan

        </div>
    </div>
</div>

<script>
    function bannerManager() {
        return {
            modalOpen: false,
            editingId: null,
            formAction: '',
            formMethod: 'POST',
            draft: { name: '', url: '', preview: '', media_id: '' },
            openAdd() {
                this.editingId = null;
                this.formAction = "{{ route('admin.settings.banners.store') }}";
                this.formMethod = 'POST';
                this.draft = { name: '', url: '', preview: '', media_id: '' };
                this.modalOpen = true;
            },
            editBanner(banner) {
                this.editingId = banner.id;
                this.formAction = "{{ url('admin/settings/banners') }}/" + banner.id;
                this.formMethod = 'PUT';
                this.draft = { name: banner.name || '', url: banner.url || '', preview: banner.preview || '', media_id: '' };
                this.modalOpen = true;
            },
            previewImage(e) {
                if (e.target.files && e.target.files[0]) {
                    this.draft.media_id = '';
                    this.draft.preview = URL.createObjectURL(e.target.files[0]);
                }
            }
        };
    }
</script>
@endsection
