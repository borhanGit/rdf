@extends('layouts.admin')

@section('admin-content')
<div x-data="customerForm()" class="max-w-2xl mx-auto">

    {{-- Header --}}
    <div class="mb-8">
        <a href="{{ route('admin.customers.show', $customer->id) }}" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-slate-700 transition-colors dark:text-slate-400 dark:hover:text-slate-200 mb-4">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            Back to Customer
        </a>
        <h1 class="text-2xl font-bold text-slate-800 dark:text-white">Edit Customer</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Update customer details.</p>
    </div>

    {{-- Form Card --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">

        {{-- Customer Header --}}
        <div class="bg-gradient-to-r from-slate-700 to-slate-800 px-8 py-6 flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-white/10 backdrop-blur-sm flex items-center justify-center">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-white">Edit Customer</h2>
                <p class="text-sm text-slate-300">{{ $customer->name }}</p>
            </div>
        </div>

        {{-- Form --}}
        <form method="POST" action="{{ route('admin.customers.update', $customer->id) }}" class="p-8 space-y-6" x-ref="customerForm" @submit="validateForm($event)">
            @csrf
            @method('PUT')

            {{-- Name --}}
            <div>
                <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Customer Name <span class="text-red-500">*</span>
                </label>
                <input type="text" id="name" name="name" x-model="name"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500"
                    placeholder="e.g. John Doe"
                    :class="errors.name ? 'border-red-400 focus:ring-red-500' : ''">
                @error('name')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
                <p x-show="errors.name" x-text="errors.name" class="mt-1.5 text-xs text-red-500 dark:text-red-400" x-cloak></p>
            </div>

            {{-- Phone --}}
            <div>
                <label for="phone" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Phone Number <span class="text-red-500">*</span>
                </label>
                <input type="tel" id="phone" name="phone" x-model="phone"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500"
                    placeholder="e.g. 01712345678"
                    :class="errors.phone ? 'border-red-400 focus:ring-red-500' : ''">
                @error('phone')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
                <p x-show="errors.phone" x-text="errors.phone" class="mt-1.5 text-xs text-red-500 dark:text-red-400" x-cloak></p>
            </div>

            {{-- Email --}}
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Email Address <span class="text-slate-400 dark:text-slate-500 font-normal">(optional)</span>
                </label>
                <input type="email" id="email" name="email" x-model="email"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500"
                    placeholder="e.g. john@example.com"
                    :class="errors.email ? 'border-red-400 focus:ring-red-500' : ''">
                @error('email')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
                <p x-show="errors.email" x-text="errors.email" class="mt-1.5 text-xs text-red-500 dark:text-red-400" x-cloak></p>
            </div>

            {{-- Address --}}
            <div>
                <label for="address" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Address <span class="text-slate-400 dark:text-slate-500 font-normal">(optional)</span>
                </label>
                <textarea id="address" name="address" x-model="address" rows="3"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 resize-none"
                    placeholder="e.g. 123 Main Street, Dhaka"
                    :class="errors.address ? 'border-red-400 focus:ring-red-500' : ''"></textarea>
                @error('address')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
                <p x-show="errors.address" x-text="errors.address" class="mt-1.5 text-xs text-red-500 dark:text-red-400" x-cloak></p>
            </div>

            {{-- Previous Due --}}
            <div>
                <label for="previous_due" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Previous Due <span class="text-slate-400 font-normal">(optional)</span>
                </label>
                <input type="number" id="previous_due" name="previous_due" step="1" min="0" value="{{ old('previous_due', $customer->previous_due) }}"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500"
                    placeholder="0">
                @error('previous_due')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-xs text-slate-400 dark:text-slate-500">Amount owed before this shop was tracked in the system. Added to this customer's total due.</p>
            </div>

            {{-- SMS due reminders --}}
            <div class="flex items-center justify-between gap-4 p-4 rounded-xl border border-slate-100 dark:border-slate-700/50 bg-slate-50 dark:bg-slate-800/40">
                <div>
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">SMS due reminders</p>
                    <p class="text-xs text-slate-400 mt-0.5">Include this customer in automatic due SMS. They are only contacted while reminders are enabled in Settings → SMS Reminders.</p>
                </div>
                <input type="checkbox" name="sms_reminders_enabled" value="1" {{ old('sms_reminders_enabled', $customer->sms_reminders_enabled) ? 'checked' : '' }}
                    class="w-5 h-5 rounded border-slate-300 dark:border-slate-600 dark:bg-slate-700 text-orange-600 focus:ring-orange-500 shrink-0">
            </div>

            {{-- Divider --}}
            <hr class="border-slate-100 dark:border-slate-700/50">

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('admin.customers.show', $customer->id) }}" class="px-6 py-3 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700">
                    Cancel
                </a>
                <button type="submit" class="px-8 py-3 text-sm font-bold text-white bg-orange-500 hover:bg-orange-600 rounded-xl shadow-lg shadow-orange-500/25 transition-all duration-200">
                    Update Customer
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function customerForm() {
    return {
        name: '{{ old('name', $customer->name) }}',
        phone: '{{ old('phone', $customer->phone) }}',
        email: '{{ old('email', $customer->email) }}',
        address: '{{ old('address', $customer->address) }}',
        errors: {},

        validateForm(e) {
            this.errors = {};

            if (!this.name || !this.name.trim()) {
                this.errors.name = 'Customer name is required.';
            } else if (this.name.trim().length > 255) {
                this.errors.name = 'Customer name is too long.';
            }

            if (!this.phone || !this.phone.trim()) {
                this.errors.phone = 'Phone number is required.';
            } else {
                const phoneRegex = /^[0-9+\-\s()]{7,30}$/;
                if (!phoneRegex.test(this.phone.trim())) {
                    this.errors.phone = 'Please enter a valid phone number (7-30 digits).';
                }
            }

            if (this.email && this.email.trim()) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(this.email.trim())) {
                    this.errors.email = 'Please enter a valid email address.';
                }
            }

            if (Object.keys(this.errors).length > 0) {
                e.preventDefault();
            }
        }
    };
}
</script>
@endpush
@endsection
