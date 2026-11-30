@extends('layouts.admin')

@section('admin-content')
<div class="max-w-2xl mx-auto">

    {{-- Header --}}
    <div class="mb-8">
        <a href="{{ route('admin.suppliers.index') }}" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-slate-700 transition-colors dark:text-slate-400 dark:hover:text-slate-200 mb-4">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            Back to Suppliers
        </a>
        <h1 class="text-2xl font-bold text-slate-800 dark:text-white">Add New Supplier</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Register a new supplier in the system.</p>
    </div>

    {{-- Form Card --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">

        {{-- Supplier Header --}}
        <div class="bg-gradient-to-r from-slate-700 to-slate-800 px-8 py-6 flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-white/10 backdrop-blur-sm flex items-center justify-center">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-white">New Supplier</h2>
                <p class="text-sm text-slate-300">Fill in the details below</p>
            </div>
        </div>

        {{-- Form --}}
        <form method="POST" action="{{ route('admin.suppliers.store') }}" class="p-8 space-y-6">
            @csrf

            {{-- Name --}}
            <div>
                <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Supplier Name <span class="text-red-500">*</span>
                </label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500"
                    placeholder="e.g. ABC Suppliers">
                @error('name')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Phone --}}
            <div>
                <label for="phone" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Phone Number <span class="text-slate-400 dark:text-slate-500 font-normal">(optional)</span>
                </label>
                <input type="tel" id="phone" name="phone" value="{{ old('phone') }}"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500"
                    placeholder="e.g. 01712345678">
                @error('phone')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Address --}}
            <div>
                <label for="address" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Address <span class="text-slate-400 dark:text-slate-500 font-normal">(optional)</span>
                </label>
                <textarea id="address" name="address" rows="3"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 resize-none"
                    placeholder="e.g. Dhaka, Bangladesh">{{ old('address') }}</textarea>
                @error('address')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Previous Payable --}}
            <div>
                <label for="previous_payable" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                    Previous Payable <span class="text-slate-400 dark:text-slate-500 font-normal">(optional)</span>
                </label>
                <input type="number" id="previous_payable" name="previous_payable" step="1" min="0" value="{{ old('previous_payable') }}"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500"
                    placeholder="0">
                @error('previous_payable')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-xs text-slate-400 dark:text-slate-500">Amount owed before this shop was tracked in the system. Added to this supplier's payable.</p>
            </div>

            {{-- Divider --}}
            <hr class="border-slate-100 dark:border-slate-700/50">

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('admin.suppliers.index') }}" class="px-6 py-3 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700">
                    Cancel
                </a>
                <button type="submit" class="px-8 py-3 text-sm font-bold text-white bg-orange-500 hover:bg-orange-600 rounded-xl shadow-lg shadow-orange-500/25 transition-all duration-200">
                    Create Supplier
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
