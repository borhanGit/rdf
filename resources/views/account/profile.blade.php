@extends('layouts.account')

@section('account-content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight">Manage Profile</h1>
        <p class="text-sm text-neutral-500 mt-1">Update your account details, delivery address and password</p>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl p-4 text-sm">{{ session('success') }}</div>
    @endif

    <div class="grid lg:grid-cols-5 gap-6 items-start">
        {{-- Profile & address --}}
        <form method="POST" action="{{ route('account.profile.update') }}" enctype="multipart/form-data" class="lg:col-span-3 bg-white border border-neutral-200 rounded-2xl p-6 space-y-5">
            @csrf
            @method('PUT')

            <h2 class="font-bold">Profile Information</h2>

            {{-- Profile photo --}}
            <div class="flex items-center gap-4">
                <div class="relative shrink-0">
                    @if ($user->avatar_url)
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                            class="w-20 h-20 rounded-full object-cover ring-2 ring-neutral-100">
                    @else
                        <span class="w-20 h-20 rounded-full brand-gradient text-white flex items-center justify-center text-2xl font-bold uppercase">
                            {{ substr($user->name, 0, 1) }}
                        </span>
                    @endif
                    @if ($isStar)
                        <x-star-badge size="lg" />
                    @endif
                </div>
                <div class="min-w-0">
                    <label class="block text-xs font-bold text-neutral-700 mb-1.5">Profile Photo</label>
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/jpg,image/webp,image/gif"
                        class="block w-full text-sm text-neutral-600 file:mr-3 file:rounded-xl file:border-0 file:bg-neutral-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-neutral-700 hover:file:bg-neutral-200">
                    <p class="text-xs text-neutral-400 mt-1.5">JPG, PNG, WEBP or GIF. Max 2MB. <span class="text-orange-500 font-medium">Recommended: 400 x 400 px (square)</span></p>
                </div>
            </div>

            @if ($isStar)
                <div class="flex items-center gap-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 px-3 py-2 text-sm font-medium">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                    You're a Star Customer — enjoy your reward on every order this month!
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="block text-xs font-bold text-neutral-700 mb-1.5">Full Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                        placeholder="Your full name"
                        class="w-full rounded-xl border bg-white px-3.5 py-3 sm:py-2.5 text-sm text-neutral-900 placeholder-neutral-400 shadow-sm transition min-h-[44px]
                            @error('name') border-red-400 focus:border-red-500 focus:ring-red-500/20 @else border-neutral-200 hover:border-neutral-300 focus:border-primary-500 focus:ring-primary-500/20 @enderror focus:outline-none focus:ring-2">
                </div>
                <div>
                    <label for="phone" class="block text-xs font-bold text-neutral-700 mb-1.5">Phone</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" required
                        placeholder="01XXXXXXXXX"
                        class="w-full rounded-xl border bg-white px-3.5 py-3 sm:py-2.5 text-sm text-neutral-900 placeholder-neutral-400 shadow-sm transition min-h-[44px]
                            @error('phone') border-red-400 focus:border-red-500 focus:ring-red-500/20 @else border-neutral-200 hover:border-neutral-300 focus:border-primary-500 focus:ring-primary-500/20 @enderror focus:outline-none focus:ring-2">
                </div>
            </div>

            <div>
                <label for="email" class="block text-xs font-bold text-neutral-700 mb-1.5">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required
                    placeholder="you@example.com"
                    class="w-full rounded-xl border bg-white px-3.5 py-3 sm:py-2.5 text-sm text-neutral-900 placeholder-neutral-400 shadow-sm transition min-h-[44px]
                        @error('email') border-red-400 focus:border-red-500 focus:ring-red-500/20 @else border-neutral-200 hover:border-neutral-300 focus:border-primary-500 focus:ring-primary-500/20 @enderror focus:outline-none focus:ring-2">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="division_id" class="block text-xs font-bold text-neutral-700 mb-1.5">Division <span class="text-red-500">*</span></label>
                    <select id="division_id" name="division_id" required
                        class="w-full rounded-xl border bg-white px-3.5 py-3 sm:py-2.5 text-sm text-neutral-900 shadow-sm transition min-h-[44px]
                            @error('division_id') border-red-400 focus:border-red-500 focus:ring-red-500/20 @else border-neutral-200 hover:border-neutral-300 focus:border-primary-500 focus:ring-primary-500/20 @enderror focus:outline-none focus:ring-2">
                        <option value="">Select Division</option>
                        @foreach ($divisions as $division)
                            <option value="{{ $division->id }}" @selected(old('division_id', $user->division_id) == $division->id)>{{ $division->name }}</option>
                        @endforeach
                    </select>
                    @error('division_id')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="district_id" class="block text-xs font-bold text-neutral-700 mb-1.5">District <span class="text-red-500">*</span></label>
                    <select id="district_id" name="district_id" required
                        class="w-full rounded-xl border bg-white px-3.5 py-3 sm:py-2.5 text-sm text-neutral-900 shadow-sm transition min-h-[44px]
                            @error('district_id') border-red-400 focus:border-red-500 focus:ring-red-500/20 @else border-neutral-200 hover:border-neutral-300 focus:border-primary-500 focus:ring-primary-500/20 @enderror focus:outline-none focus:ring-2">
                        <option value="">Select District</option>
                        @foreach ($districts as $district)
                            <option value="{{ $district->id }}" data-division="{{ $district->division_id }}" @selected(old('district_id', $user->district_id) == $district->id)>{{ $district->name }}</option>
                        @endforeach
                    </select>
                    @error('district_id')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="address" class="block text-xs font-bold text-neutral-700 mb-1.5">Delivery Address</label>
                <textarea id="address" name="address" rows="3"
                    placeholder="House, road, area — used to prefill your checkout shipping address"
                    class="w-full rounded-xl border bg-white px-3.5 py-3 sm:py-2.5 text-sm text-neutral-900 placeholder-neutral-400 shadow-sm transition resize-none min-h-[44px]
                        @error('address') border-red-400 focus:border-red-500 focus:ring-red-500/20 @else border-neutral-200 hover:border-neutral-300 focus:border-primary-500 focus:ring-primary-500/20 @enderror focus:outline-none focus:ring-2">{{ old('address', $user->address) }}</textarea>
            </div>

            <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold px-6 py-2.5 rounded-xl shadow-sm transition">
                Save Changes
            </button>
        </form>

        {{-- Password --}}
        <form method="POST" action="{{ route('account.password.update') }}" class="lg:col-span-2 bg-white border border-neutral-200 rounded-2xl p-6 space-y-5">
            @csrf
            @method('PUT')

            <h2 class="font-bold">Change Password</h2>

            <div>
                <label for="current_password" class="block text-xs font-bold text-neutral-700 mb-1.5">Current Password</label>
                <input id="current_password" type="password" name="current_password" required
                    placeholder="••••••••"
                    class="w-full rounded-xl border bg-white px-3.5 py-3 sm:py-2.5 text-sm text-neutral-900 placeholder-neutral-400 shadow-sm transition min-h-[44px]
                        @error('current_password') border-red-400 focus:border-red-500 focus:ring-red-500/20 @else border-neutral-200 hover:border-neutral-300 focus:border-primary-500 focus:ring-primary-500/20 @enderror focus:outline-none focus:ring-2">
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-neutral-700 mb-1.5">New Password</label>
                <input id="password" type="password" name="password" required
                    placeholder="At least 8 characters"
                    class="w-full rounded-xl border bg-white px-3.5 py-3 sm:py-2.5 text-sm text-neutral-900 placeholder-neutral-400 shadow-sm transition min-h-[44px]
                        @error('password') border-red-400 focus:border-red-500 focus:ring-red-500/20 @else border-neutral-200 hover:border-neutral-300 focus:border-primary-500 focus:ring-primary-500/20 @enderror focus:outline-none focus:ring-2">
                @error('password')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-neutral-700 mb-1.5">Confirm New Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required
                    placeholder="Repeat new password"
                    class="w-full rounded-xl border bg-white px-3.5 py-3 sm:py-2.5 text-sm text-neutral-900 placeholder-neutral-400 shadow-sm transition min-h-[44px]
                        border-neutral-200 hover:border-neutral-300 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
            </div>

            <button type="submit" class="w-full bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold px-6 py-2.5 rounded-xl transition">
                Update Password
            </button>
        </form>
    </div>
</div>

<script>
    // Cascading dropdown: show only the districts of the selected division.
    // All district options are rendered server-side and filtered client-side,
    // so the form works even before JS loads (validation still enforces both).
    (function () {
        var divisionSelect = document.getElementById('division_id');
        var districtSelect = document.getElementById('district_id');
        if (!divisionSelect || !districtSelect) return;

        var allOptions = Array.prototype.slice.call(districtSelect.options);

        function filterDistricts(keepValue) {
            var selectedDivision = divisionSelect.value;
            var current = keepValue ? districtSelect.value : '';

            // Remove all options except the placeholder
            while (districtSelect.options.length > 1) {
                districtSelect.remove(1);
            }

            allOptions.forEach(function (option) {
                if (!option.dataset.division || option.dataset.division === selectedDivision) {
                    districtSelect.add(option);
                }
            });

            // Restore selection if it still belongs to the chosen division
            if (current && districtSelect.querySelector('option[value="' + current + '"]')) {
                districtSelect.value = current;
            } else {
                districtSelect.value = '';
                districtSelect.selectedIndex = 0;
            }
        }

        divisionSelect.addEventListener('change', function () { filterDistricts(false); });
        filterDistricts(true); // initial filter, preserving saved/old selection
    })();
</script>
@endsection
