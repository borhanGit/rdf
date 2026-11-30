@extends('layouts.admin')

@section('admin-content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-bold dark:text-white">Staff</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">People who can log in to the admin panel, each with an assigned role.</p>
        </div>
        @can('add_staff')
        <a href="{{ route('admin.staffs.create') }}"
            class="inline-flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-orange-600 to-orange-500 text-white text-sm font-semibold rounded-xl shadow-lg shadow-orange-500/25 hover:shadow-orange-500/40 hover:from-orange-700 hover:to-orange-600 transition-all duration-200">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
            <span>Add Staff</span>
        </a>
        @endcan
    </div>

    <div class="bg-white dark:bg-[#1C2434] rounded-xl border border-neutral-200 dark:border-slate-700/50 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 uppercase text-xs">
                <tr>
                    <th class="text-left font-semibold px-5 py-3">Name</th>
                    <th class="text-left font-semibold px-5 py-3">Email</th>
                    <th class="text-left font-semibold px-5 py-3">Phone</th>
                    <th class="text-left font-semibold px-5 py-3">Role</th>
                    <th class="text-right font-semibold px-5 py-3">Salary</th>
                    <th class="text-right font-semibold px-5 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-700/50">
                @forelse ($staffs as $staff)
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                        <td class="px-5 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $staff->user->name }}</td>
                        <td class="px-5 py-3 text-slate-500 dark:text-slate-400">{{ $staff->user->email }}</td>
                        <td class="px-5 py-3 text-slate-500 dark:text-slate-400">{{ $staff->user->phone ?? '-' }}</td>
                        <td class="px-5 py-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-orange-100 text-orange-700 text-xs font-semibold dark:bg-orange-900/30 dark:text-orange-400">
                                {{ $staff->role->name ?? 'No role' }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right text-sm text-slate-600 dark:text-slate-300">{{ $staff->salary_amount ? format_price($staff->salary_amount) : '—' }}</td>
                        <td class="px-5 py-3">
                            <div class="flex items-center justify-end gap-2">
                                @can('edit_staff')
                                <a href="{{ route('admin.staffs.edit', $staff) }}"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-700 dark:text-slate-200 dark:hover:bg-slate-600 transition-colors">Edit</a>
                                @endcan
                                @can('delete_staff')
                                <form action="{{ route('admin.staffs.destroy', $staff) }}" method="POST" onsubmit="return confirm('Delete this staff member? This also removes their login account.');">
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
                        <td colspan="6" class="px-5 py-10 text-center text-slate-400 dark:text-slate-500">No staff members yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-1">
        {{ $staffs->links() }}
    </div>
</div>
@endsection
