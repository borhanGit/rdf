@extends('layouts.admin')

@section('admin-content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800 dark:text-white">Attributes</h1>
        <p class="text-slate-500 dark:text-slate-400 text-sm">Manage product attributes like size, color, and material.</p>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <!-- List Table -->
        <div class="lg:col-span-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-sm overflow-hidden h-fit">
            <div class="p-5 border-b border-slate-100 dark:border-slate-700 flex justify-between items-center">
                <h2 class="font-bold text-slate-800 dark:text-white">All Attributes</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead>
                        <tr class="text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/50">
                            <th class="px-6 py-4 font-semibold uppercase text-[11px] tracking-wider">#</th>
                            <th class="px-6 py-4 font-semibold uppercase text-[11px] tracking-wider">Name</th>
                            <th class="px-6 py-4 font-semibold uppercase text-[11px] tracking-wider">Values</th>
                            <th class="px-6 py-4 font-semibold uppercase text-[11px] tracking-wider text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse ($attributes as $key => $attribute)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                <td class="px-6 py-4 text-slate-500 dark:text-slate-400 font-medium">
                                    {{ $attributes->firstItem() + $key }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-800 dark:text-white">{{ $attribute->name }}</div>
                                    <div class="text-[11px] text-slate-400 uppercase tracking-tighter mt-0.5">
                                        {{ $attribute->is_active ? 'Active' : 'Inactive' }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse ($attribute->values as $value)
                                            <span class="inline-flex items-center gap-1.5 bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 text-[11px] font-bold px-2 py-0.5 rounded-md border border-slate-200 dark:border-slate-600">
                                                @if ($value->color_code)
                                                    <span class="w-2.5 h-2.5 rounded-full ring-1 ring-slate-300 dark:ring-slate-500" style="background: {{ $value->color_code }}"></span>
                                                @endif
                                                {{ $value->value }}
                                            </span>
                                        @empty
                                            <span class="text-slate-400 dark:text-slate-500 text-xs">No values</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        @can('edit_products')
                                        <a href="{{ route('admin.attributes.edit', $attribute) }}"
                                            class="p-2 text-orange-600 hover:bg-orange-50 dark:hover:bg-orange-900/30 rounded-lg transition-colors"
                                            title="Edit & Manage Values">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        </a>
                                        @endcan
                                        @can('delete_products')
                                        <form method="POST" action="{{ route('admin.attributes.destroy', $attribute) }}" class="inline-block"
                                            onsubmit="return confirm('Are you sure? This will delete all associated values.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/30 rounded-lg transition-colors">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500">
                                    <div class="flex flex-col items-center">
                                        <svg class="w-12 h-12 mb-3 text-slate-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                        <p>No attributes found</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($attributes->hasPages())
                <div class="p-5 border-t border-slate-100 dark:border-slate-700 bg-slate-50/30 dark:bg-slate-900/30">
                    {{ $attributes->links() }}
                </div>
            @endif
        </div>

        @can('create_products')
        <!-- Add Form -->
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-sm overflow-hidden h-fit">
            <div class="p-5 border-b border-slate-100 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/50">
                <h2 class="font-bold text-slate-800 dark:text-white">Add New Attribute</h2>
            </div>
            <div class="p-6">
                <form method="POST" action="{{ route('admin.attributes.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Attribute Name</label>
                        <input type="text" name="name" required placeholder="e.g. Size, Color, Material"
                            class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 transition-all dark:text-white">
                    </div>

                    <button class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-2.5 px-4 rounded-xl transition-all shadow-sm shadow-orange-200 dark:shadow-none">
                        Create Attribute
                    </button>
                </form>
                <div class="mt-6 p-4 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-100 dark:border-slate-800">
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed italic">
                        <span class="font-bold text-slate-700 dark:text-slate-300 not-italic">Pro Tip:</span> Attributes define the properties of your products. After creating an attribute, you can manage its specific values (like 'Small', 'Red', 'Cotton') in the edit section.
                    </p>
                </div>
            </div>
        </div>
        @endcan
    </div>
@endsection
