@extends('layouts.admin')

@section('admin-content')
<div class="max-w-5xl mx-auto space-y-6">
    <header class="flex flex-col gap-1">
        <h1 class="text-2xl font-bold text-slate-800 tracking-tight dark:text-white">My Profile</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Update your account details and change your password.</p>
    </header>

    @if (session('success'))
        <div class="flex items-center gap-3 bg-emerald-50 border border-emerald-100 text-emerald-700 px-4 py-3 rounded-xl shadow-sm dark:bg-emerald-900/20 dark:border-emerald-800/50 dark:text-emerald-400">
            <svg class="w-5 h-5 text-emerald-500 dark:text-emerald-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif

    <div class="grid lg:grid-cols-5 gap-6 items-start">
        {{-- Profile information --}}
        <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="lg:col-span-3 bg-white dark:bg-[#1C2434] border border-slate-100 dark:border-slate-700/50 rounded-2xl p-6 space-y-5 shadow-sm">
            @csrf
            @method('PUT')

            <h2 class="font-bold text-slate-800 dark:text-white">Profile Information</h2>

            <div class="flex items-center gap-4">
                <div class="shrink-0">
                    @if ($user->avatar_url)
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                            class="w-20 h-20 rounded-full object-cover ring-2 ring-slate-100 dark:ring-slate-700">
                    @else
                        <span class="w-20 h-20 rounded-full bg-blue-100 flex items-center justify-center text-2xl font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                            {{ substr($user->name, 0, 1) }}
                        </span>
                    @endif
                </div>
                <div class="min-w-0">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Profile Photo</label>
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/jpg,image/webp,image/gif"
                        class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200 dark:file:bg-slate-700 dark:file:text-slate-200 dark:hover:file:bg-slate-600">
                    <p class="text-xs text-slate-400 mt-1.5">JPG, PNG, WEBP or GIF. Max 2MB. <span class="text-orange-500 font-medium">Recommended: 400 x 400 px (square)</span></p>
                </div>
            </div>

            @if ($errors->any())
                <div class="bg-red-50 border border-red-100 text-red-700 px-4 py-3 rounded-xl shadow-sm text-sm space-y-1 dark:bg-red-900/20 dark:border-red-800/50 dark:text-red-400">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Full Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 shadow-sm transition
                            @error('name') border-red-400 focus:border-red-500 focus:ring-red-500/20 @else border-slate-200 hover:border-slate-300 focus:border-orange-500 focus:ring-orange-500/20 dark:bg-slate-800/50 dark:border-slate-700 dark:text-white dark:hover:border-slate-600 @enderror focus:outline-none focus:ring-2">
                </div>
                <div>
                    <label for="phone" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Phone</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" required
                        class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 shadow-sm transition
                            @error('phone') border-red-400 focus:border-red-500 focus:ring-red-500/20 @else border-slate-200 hover:border-slate-300 focus:border-orange-500 focus:ring-orange-500/20 dark:bg-slate-800/50 dark:border-slate-700 dark:text-white dark:hover:border-slate-600 @enderror focus:outline-none focus:ring-2">
                </div>
            </div>

            <div>
                <label for="email" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required
                    class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 shadow-sm transition
                        @error('email') border-red-400 focus:border-red-500 focus:ring-red-500/20 @else border-slate-200 hover:border-slate-300 focus:border-orange-500 focus:ring-orange-500/20 dark:bg-slate-800/50 dark:border-slate-700 dark:text-white dark:hover:border-slate-600 @enderror focus:outline-none focus:ring-2">
            </div>

            <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold px-6 py-2.5 rounded-xl shadow-sm transition">
                Save Changes
            </button>
        </form>

        {{-- Password --}}
        <form method="POST" action="{{ route('admin.profile.password.update') }}" class="lg:col-span-2 bg-white dark:bg-[#1C2434] border border-slate-100 dark:border-slate-700/50 rounded-2xl p-6 space-y-5 shadow-sm">
            @csrf
            @method('PUT')

            <h2 class="font-bold text-slate-800 dark:text-white">Change Password</h2>

            <div>
                <label for="current_password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Current Password</label>
                <input id="current_password" type="password" name="current_password" required
                    class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 shadow-sm transition
                        @error('current_password') border-red-400 focus:border-red-500 focus:ring-red-500/20 @else border-slate-200 hover:border-slate-300 focus:border-orange-500 focus:ring-orange-500/20 dark:bg-slate-800/50 dark:border-slate-700 dark:text-white dark:hover:border-slate-600 @enderror focus:outline-none focus:ring-2">
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">New Password</label>
                <input id="password" type="password" name="password" required
                    class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 shadow-sm transition
                        @error('password') border-red-400 focus:border-red-500 focus:ring-red-500/20 @else border-slate-200 hover:border-slate-300 focus:border-orange-500 focus:ring-orange-500/20 dark:bg-slate-800/50 dark:border-slate-700 dark:text-white dark:hover:border-slate-600 @enderror focus:outline-none focus:ring-2">
                @error('password')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Confirm New Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required
                    class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 shadow-sm transition border-slate-200 hover:border-slate-300 focus:border-orange-500 focus:ring-orange-500/20 dark:bg-slate-800/50 dark:border-slate-700 dark:text-white dark:hover:border-slate-600 focus:outline-none focus:ring-2">
            </div>

            <button type="submit" class="w-full bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold px-6 py-2.5 rounded-xl transition">
                Update Password
            </button>
        </form>
    </div>
</div>
@endsection
