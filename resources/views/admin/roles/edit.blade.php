@extends('layouts.admin')

@section('admin-content')
<div class="max-w-3xl mx-auto">
    <div class="mb-8">
        <a href="{{ route('admin.roles.index') }}" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            Back to Roles
        </a>
        <h1 class="text-2xl font-bold text-slate-800 dark:text-white mt-2">Edit Role</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Update role name and permissions.</p>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden dark:bg-[#1C2434] dark:border-slate-700/50">

        {{-- Role Header --}}
        <div class="bg-gradient-to-r from-slate-700 to-slate-800 px-8 py-6 flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-white/10 backdrop-blur-sm flex items-center justify-center">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-white">Edit Role</h2>
                <p class="text-sm text-slate-300">{{ $role->name }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="p-8 space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Role name <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $role->name) }}"
                    class="w-full border border-neutral-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500"
                    placeholder="e.g. Cashier">
                @error('name')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <p class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-3">Permissions <span class="text-red-500">*</span></p>
                <div class="space-y-5">
                    @foreach ($permissions as $section => $items)
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">{{ $section }}</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                @foreach ($items as $permission)
                                    <label class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 cursor-pointer">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                            {{ (in_array($permission->name, old('permissions', $rolePermissions))) ? 'checked' : '' }}
                                            class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                        <span class="text-sm text-slate-700 dark:text-slate-200">{{ $permission->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                @error('permissions')
                    <p class="mt-1.5 text-xs text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <hr class="border-slate-100 dark:border-slate-700/50">

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('admin.roles.index') }}" class="px-6 py-3 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700">Cancel</a>
                <button type="submit" class="px-8 py-3 text-sm font-bold text-white bg-orange-500 hover:bg-orange-600 rounded-xl shadow-lg shadow-orange-500/25 transition-all duration-200">
                    Update Role
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
