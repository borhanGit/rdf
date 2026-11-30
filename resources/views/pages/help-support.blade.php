@extends('layouts.app')

@section('content')
<div class="max-w-[1800px] mx-auto px-4 py-8">
    {{-- Page header --}}
    <div class="mb-8">
        <h1 class="text-2xl font-extrabold tracking-tight">Help &amp; Support</h1>
        <p class="text-sm text-neutral-500 mt-1">Find answers to common questions, or reach us directly.</p>
    </div>

    <div class="grid lg:grid-cols-3 gap-8 items-start">
        {{-- FAQ --}}
        <div class="lg:col-span-2 space-y-4">
            <h2 class="text-lg font-bold">Frequently Asked Questions</h2>

            @forelse ($faqs as $faq)
                <details class="group bg-white border border-neutral-200 rounded-2xl overflow-hidden">
                    <summary class="flex items-center justify-between gap-4 px-5 py-4 cursor-pointer select-none list-none [&::-webkit-details-marker]:hidden hover:bg-neutral-50 transition-colors">
                        <span class="text-sm font-semibold text-neutral-800">{{ $faq['q'] }}</span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0 text-neutral-400 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                    </summary>
                    <div class="px-5 pb-5 text-sm text-neutral-600 leading-relaxed whitespace-pre-line">{{ $faq['a'] }}</div>
                </details>
            @empty
                <p class="text-sm text-neutral-500 bg-white border border-neutral-200 rounded-2xl p-5">No questions published yet. Please check back soon.</p>
            @endforelse
        </div>

        {{-- Contact card (dynamic from Admin → Settings → Branding) --}}
        <aside class="bg-white border border-neutral-200 rounded-2xl p-6 space-y-5 lg:sticky lg:top-24">
            <h2 class="text-lg font-bold">Contact Us</h2>

            @if (setting('store_name'))
                <p class="font-semibold text-neutral-800">{{ setting('store_name') }}</p>
            @endif

            @if (setting('store_address'))
                <p class="flex items-start gap-3 text-sm text-neutral-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mt-0.5 shrink-0 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>{{ setting('store_address') }}</span>
                </p>
            @endif

            @if (setting('store_phone'))
                <p class="flex items-start gap-3 text-sm text-neutral-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mt-0.5 shrink-0 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                    <a href="tel:{{ setting('store_phone') }}" class="hover:text-orange-600 break-all">{{ setting('store_phone') }}</a>
                </p>
            @endif

            @if (setting('store_email'))
                <p class="flex items-start gap-3 text-sm text-neutral-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mt-0.5 shrink-0 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <a href="mailto:{{ setting('store_email') }}" class="hover:text-orange-600 break-all">{{ setting('store_email') }}</a>
                </p>
            @endif

            @if (! setting('store_phone') && ! setting('store_email') && ! setting('store_address'))
                <p class="text-sm text-neutral-500">Contact details have not been published yet.</p>
            @endif
        </aside>
    </div>
</div>
@endsection
