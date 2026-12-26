@extends('layouts.admin')

@section('admin-content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <h2 class="text-xl font-bold dark:text-white">Categories</h2>
        <div class="flex items-center gap-3">
            @can('update_settings')
            <form method="POST" action="{{ route('admin.settings.clear-homepage-cache') }}" onsubmit="return confirm('Clear homepage cache?')">
                @csrf
                <button class="text-xs font-medium text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 border border-slate-200 dark:border-slate-600 rounded-lg px-3 py-2 transition-colors">Clear Home Cache</button>
            </form>
            @endcan
            @can('create_products')
            <a href="{{ route('admin.categories.create') }}" class="bg-neutral-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-neutral-700">+ New Category</a>
            @endcan
        </div>
    </div>

    <div class="bg-white dark:bg-[#1C2434] rounded-xl border border-neutral-200 dark:border-slate-700/50 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-neutral-50 dark:bg-slate-800/50 text-left text-neutral-500 dark:text-slate-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Category</th>
                    <th class="px-4 py-3 font-medium">Code</th>
                    <th class="px-4 py-3 font-medium">Products</th>
                    <th class="px-4 py-3 font-medium">Home</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-slate-700/50">
                @forelse ($categories as $category)
                    <tr class="hover:bg-neutral-50 dark:hover:bg-slate-800/30">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                @if ($category->image_thumb)
                                    <img src="{{ $category->image_thumb }}" alt="" class="w-8 h-8 rounded-lg object-cover">
                                @endif
                                <div>
                                    @if ($category->parent)
                                        <span class="text-xs text-neutral-400 dark:text-slate-400">{{ $category->parent->name }} &rarr;</span>
                                    @endif
                                    <span class="font-semibold dark:text-white">{{ $category->name }}</span>
                                    @if ($category->children_count > 0)
                                        <span class="ml-1.5 px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-[10px] font-semibold text-slate-500 dark:text-slate-300">{{ $category->children_count }} sub</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 dark:text-slate-300 font-mono text-xs font-bold">{{ $category->code }}</td>
                        <td class="px-4 py-3 dark:text-slate-300">{{ $category->products_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @if ($category->is_featured)
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">Featured</span>
                                @endif
                                @if ($category->is_curated)
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">Curated</span>
                                @endif
                                @if (! $category->is_featured && ! $category->is_curated)
                                    <span class="text-xs text-neutral-400 dark:text-slate-500">&mdash;</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $category->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-neutral-100 text-neutral-500 dark:bg-slate-700 dark:text-slate-400' }}">
                                {{ $category->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            @can('edit_products')
                            <a href="{{ route('admin.categories.edit', $category) }}" class="text-neutral-900 dark:text-white hover:underline text-xs font-medium">Edit</a>
                            @endcan
                            @can('delete_products')
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Delete this category?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-red-600 dark:text-red-400 hover:underline text-xs">Delete</button>
                            </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-neutral-500 dark:text-slate-400">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $categories->links() }}</div>
</div>
@endsection
