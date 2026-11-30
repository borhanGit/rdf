@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-extrabold tracking-tight mb-6">Checkout</h1>

    {{-- General errors only (cart/stock). Field errors render inline. --}}
    @if ($errors->has('message'))
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 mb-6 text-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->get('message') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Free Delivery Banner --}}
    @if ($isDeliveryFree && $freeDeliveryMessage)
        <div class="mb-6 bg-gradient-to-r from-emerald-50 to-emerald-100 border border-emerald-200 text-emerald-800 rounded-xl p-4 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600" fill="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span class="font-semibold text-emerald-800">{{ $freeDeliveryMessage }}</span>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('checkout.place-order') }}" class="grid lg:grid-cols-3 gap-8"
        x-data="{ method: '{{ $defaultMethod }}',
            charges: {{ json_encode(['inside' => $codChargeInside, 'outside' => $codChargeOutside]) }},
            subtotal: {{ $subtotal }},
            starDiscount: {{ $starDiscount }},
            dhakaIds: @js($dhakaDistrictIds),
            districtVal: '{{ $defaultDistrictId ?? '' }}',
            isDeliveryFree: {{ $isDeliveryFree ? 'true' : 'false' }},
            districtVal: '{{ $defaultDistrictId ?? '' }}',
            get isInside() { return this.dhakaIds.includes(Number(this.districtVal)); },
            get codCharge() { return this.method === 'cod' && !this.isDeliveryFree ? (this.isInside ? this.charges.inside : this.charges.outside) : 0; },
            get total() { return Math.max(0, this.subtotal - this.starDiscount + this.codCharge); } }">
        @csrf

        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white border border-neutral-200 rounded-2xl p-6 space-y-4">
                <h2 class="font-bold text-lg">Shipping Information</h2>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Full Name *</label>
                        <input type="text" name="customer_name" value="{{ old('customer_name', auth()->user()->name ?? '') }}" required
                            class="w-full border border-neutral-300 rounded-xl px-3 py-3 sm:py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 min-h-[44px] @error('customer_name') border-red-400 focus:ring-red-500 @enderror">
                        @error('customer_name')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Phone *</label>
                        <input type="text" name="customer_phone" value="{{ old('customer_phone', auth()->user()->phone ?? '') }}" required
                            class="w-full border border-neutral-300 rounded-xl px-3 py-3 sm:py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 min-h-[44px] @error('customer_phone') border-red-400 focus:ring-red-500 @enderror">
                        @error('customer_phone')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Email *</label>
                        <input type="email" name="customer_email" value="{{ old('customer_email', auth()->user()->email ?? '') }}" required
                        class="w-full border border-neutral-300 rounded-xl px-3 py-3 sm:py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 min-h-[44px] @error('customer_email') border-red-400 focus:ring-red-500 @enderror">
                        @error('customer_email')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Division *</label>
                        <select id="division_id" name="division_id" required
                            class="w-full border border-neutral-300 rounded-xl px-3 py-3 sm:py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 min-h-[44px]">
                            <option value="">Select Division</option>
                            @foreach ($divisions as $division)
                                <option value="{{ $division->id }}" @selected(old('division_id', $defaultDivisionId) == $division->id)>{{ $division->name }}</option>
                            @endforeach
                        </select>
                        @error('division_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">District *</label>
                        <select id="district_id" name="district_id" required x-model="districtVal"
                            class="w-full border border-neutral-300 rounded-xl px-3 py-3 sm:py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 min-h-[44px]">
                            <option value="">Select District</option>
                            @foreach ($districts as $district)
                                <option value="{{ $district->id }}" data-division="{{ $district->division_id }}" @selected(old('district_id', $defaultDistrictId) == $district->id)>{{ $district->name }}</option>
                            @endforeach
                        </select>
                        @error('district_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Shipping Address *</label>
                    <textarea name="shipping_address" rows="3" required
                        class="w-full border border-neutral-300 rounded-xl px-3 py-3 sm:py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 min-h-[44px] @error('shipping_address') border-red-400 focus:ring-red-500 @enderror">{{ old('shipping_address', auth()->user()->address ?? '') }}</textarea>
                    @error('shipping_address')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Order Note (optional)</label>
                    <textarea name="note" rows="2"
                        class="w-full border border-neutral-300 rounded-xl px-3 py-3 sm:py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 min-h-[44px]">{{ old('note') }}</textarea>
                    @error('note')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="bg-white border border-neutral-200 rounded-2xl p-6 space-y-4">
                <h2 class="font-bold text-lg">Payment Method</h2>

                @php
                    $methods = collect(explode(',', $paymentMethods))->map(fn ($m) => trim($m))->filter();
                @endphp

                <div class="space-y-3">
                    @if ($methods->contains('cod'))
                        <label class="flex items-start gap-3 border-2 border-neutral-200 rounded-xl p-4 cursor-pointer hover:border-primary-500 has-[:checked]:border-primary-600 has-[:checked]:bg-primary-50/50 transition">
                            <input type="radio" name="payment_method" value="cod" x-model="method" {{ $defaultMethod === 'cod' ? 'checked' : '' }} class="mt-1 accent-primary-600">
                            <div>
                                <p class="font-semibold text-sm">Cash on Delivery</p>
                                <p class="text-xs text-neutral-500 mt-0.5">Pay in cash when you receive your order.</p>
                            </div>
                        </label>
                    @endif

                    @if ($methods->contains('stripe'))
                        <label class="flex items-start gap-3 border-2 border-neutral-200 rounded-xl p-4 cursor-pointer hover:border-primary-500 has-[:checked]:border-primary-600 has-[:checked]:bg-primary-50/50 transition">
                            <input type="radio" name="payment_method" value="stripe" x-model="method" {{ $defaultMethod === 'stripe' ? 'checked' : '' }} class="mt-1 accent-primary-600">
                            <div>
                                <p class="font-semibold text-sm">Pay with Card (Stripe)</p>
                                <p class="text-xs text-neutral-500 mt-0.5">Pay securely with credit or debit card.</p>
                            </div>
                        </label>
                    @endif

                    @if ($methods->contains('sslcommerz'))
                        <label class="flex items-start gap-3 border-2 border-neutral-200 rounded-xl p-4 cursor-pointer hover:border-primary-500 has-[:checked]:border-primary-600 has-[:checked]:bg-primary-50/50 transition">
                            <input type="radio" name="payment_method" value="sslcommerz" x-model="method" {{ $defaultMethod === 'sslcommerz' ? 'checked' : '' }} class="mt-1 accent-primary-600">
                            <div>
                                <p class="font-semibold text-sm">Card / Mobile Banking / Internet Banking</p>
                                <p class="text-xs text-neutral-500 mt-0.5">Pay via SSLCommerz — Visa, Mastercard, bKash, Nagad, Rocket &amp; more.</p>
                            </div>
                        </label>
                    @endif
                </div>

                @error('payment_method')<p class="text-xs text-red-600 mt-2">{{ $message }}</p>@enderror

                @if ($methods->contains('cod'))
                    <div class="mt-5 rounded-xl bg-neutral-50 border border-neutral-200 p-4" x-show="method === 'cod' && !isDeliveryFree" x-cloak>
                        <p class="text-xs text-neutral-500">
                            COD charge is based on your selected district:
                            <span class="font-semibold text-neutral-700" x-text="isInside ? 'Inside Dhaka' : 'Outside Dhaka'"></span> —
                            <span class="font-semibold text-neutral-700" x-text="formatMoney(codCharge)"></span>,
                            collected in cash on delivery.
                        </p>
                    </div>
                @endif
            </div>
        </div>

        <div class="lg:col-span-1">
            <div class="bg-white border border-neutral-200 rounded-2xl p-6 sticky top-24">
                <h2 class="font-bold text-lg mb-4">Order Summary</h2>

                <div x-show="starDiscount > 0" x-cloak class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 px-3 py-2 text-xs font-semibold flex items-center gap-2">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                    Star Customer discount applied!
                </div>

                <div class="space-y-3 max-h-64 overflow-y-auto mb-4">
                    @foreach ($items as $item)
                        @php
                            $price = $item->cart_variation ? $item->cart_variation->effective_price : $item->effective_price;
                        @endphp
                        <div class="flex items-center gap-3">
                            <img src="{{ $item->image ?: placeholder_image() }}" alt="{{ $item->name }}" class="w-12 h-12 rounded-lg object-cover bg-neutral-100">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium truncate">{{ $item->name }}</p>
                                @if ($item->cart_variant)
                                    <span class="inline-block bg-neutral-100 text-neutral-600 text-[10px] font-medium px-1.5 py-0.5 rounded-full">{{ $item->cart_variant }}</span>
                                @endif
                                <p class="text-xs text-neutral-500">{{ format_quantity($item->cart_quantity) }} × {{ format_price($price) }}</p>
                            </div>
                            <span class="text-sm font-semibold">{{ format_price($price * $item->cart_quantity) }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="space-y-2 text-sm border-t border-neutral-200 pt-4">
                    <div class="flex justify-between">
                        <span class="text-neutral-600">Subtotal ({{ $items->count() }} items)</span>
                        <span>{{ format_price($subtotal) }}</span>
                    </div>
                    <div class="flex justify-between text-emerald-600" x-show="starDiscount > 0" x-cloak>
                        <span class="font-medium">Star Customer Discount</span>
                        <span x-text="'- ' + formatMoney(starDiscount)"></span>
                    </div>
                    <div class="flex justify-between" x-show="codCharge > 0" x-cloak>
                        <span class="text-neutral-600">COD Charge (<span x-text="isInside ? 'Inside Dhaka' : 'Outside Dhaka'"></span>)</span>
                        <span x-text="formatMoney(codCharge)"></span>
                    </div>
                    <div class="border-t border-neutral-200 pt-3 flex justify-between text-base">
                        <span class="font-bold">Total</span>
                        <span class="font-bold" x-text="formatMoney(total)"></span>
                    </div>
                </div>

                <button class="w-full brand-gradient text-white rounded-xl py-3 font-bold mt-5 hover:opacity-90">
                    Place Order
                </button>
                <a href="{{ route('cart.index') }}" class="block text-center text-sm text-neutral-600 mt-3 hover:underline">Back to Cart</a>
            </div>
        </div>
    </form>
</div>

<script>
    // Cascading dropdown: show only the districts of the selected division.
    // All district options are rendered server-side and filtered client-side.
    (function () {
        var divisionSelect = document.getElementById('division_id');
        var districtSelect = document.getElementById('district_id');
        if (!divisionSelect || !districtSelect) return;

        var allOptions = Array.prototype.slice.call(districtSelect.options);

        function filterDistricts(keepValue) {
            var selectedDivision = divisionSelect.value;
            var current = keepValue ? districtSelect.value : '';

            while (districtSelect.options.length > 1) {
                districtSelect.remove(1);
            }

            allOptions.forEach(function (option) {
                if (!option.dataset.division || option.dataset.division === selectedDivision) {
                    districtSelect.add(option);
                }
            });

            if (current && districtSelect.querySelector('option[value="' + current + '"]')) {
                districtSelect.value = current;
            } else {
                districtSelect.value = '';
                districtSelect.selectedIndex = 0;
            }

            // Sync Alpine x-model (programmatic value changes emit no events)
            districtSelect.dispatchEvent(new Event('change', { bubbles: true }));
        }

        divisionSelect.addEventListener('change', function () { filterDistricts(false); });
        filterDistricts(true); // initial filter, preserving saved/old selection
    })();
</script>
@endsection
