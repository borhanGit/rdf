@extends('layouts.admin')

@section('admin-content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400 mb-2">
                <a href="{{ route('admin.attributes.index') }}" class="hover:text-orange-600 transition-colors">Attributes</a>
                <span>/</span>
                <span class="text-slate-900 dark:text-white font-medium">{{ $attribute->name }}</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-white">Manage Attribute</h1>
        </div>
        <a href="{{ route('admin.attributes.index') }}" class="flex items-center gap-2 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium text-sm transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to List
        </a>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <!-- Values List -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/50">
                    <h2 class="font-bold text-slate-800 dark:text-white">Attribute Values</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-700 bg-slate-50/30 dark:bg-slate-900/30">
                                <th class="px-6 py-4 font-semibold uppercase text-[11px] tracking-wider">Value</th>
                                <th class="px-6 py-4 font-semibold uppercase text-[11px] tracking-wider">Color Swatch</th>
                                <th class="px-6 py-4 font-semibold uppercase text-[11px] tracking-wider text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse ($values as $value)
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-slate-800 dark:text-white">{{ $value->value }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($value->color_code)
                                            <div class="flex items-center gap-3">
                                                <div class="w-6 h-6 rounded-full ring-2 ring-slate-200 dark:ring-slate-700 shadow-sm" style="background: {{ $value->color_code }}"></div>
                                                <code class="text-[10px] bg-slate-100 dark:bg-slate-900 px-1.5 py-0.5 rounded text-slate-500 dark:text-slate-400 font-mono">
                                                    {{ strtoupper($value->color_code) }}
                                                </code>
                                            </div>
                                        @else
                                            <span class="text-slate-400 dark:text-slate-600 text-[11px] italic">None</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <form method="POST" action="{{ route('admin.attributes.values.destroy', [$attribute, $value]) }}"
                                            onsubmit="return confirm('Delete this value?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:text-rose-700 font-bold text-[11px] uppercase tracking-wider transition-colors">
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500">
                                        No values added yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($values->hasPages())
                    <div class="p-5 border-t border-slate-100 dark:border-slate-700 bg-slate-50/30 dark:bg-slate-900/30">
                        {{ $values->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- Sidebar Forms -->
        <div class="space-y-6">
            <!-- Edit Attribute -->
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/50">
                    <h2 class="font-bold text-slate-800 dark:text-white">General Settings</h2>
                </div>
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.attributes.update', $attribute) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Attribute Name</label>
                            <input type="text" name="name" value="{{ $attribute->name }}" required
                                class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 transition-all dark:text-white">
                        </div>
                        <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-100 dark:border-slate-700">
                            <div class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" {{ $attribute->is_active ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-gray-600 peer-checked:bg-orange-500"></div>
                            </div>
                            <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Active Status</span>
                        </div>
                        <button class="w-full bg-slate-900 dark:bg-orange-500 hover:bg-slate-800 dark:hover:bg-orange-600 text-white font-bold py-2.5 px-4 rounded-xl transition-all">
                            Save Changes
                        </button>
                    </form>
                </div>
            </div>

            <!-- Add Value -->
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/50">
                    <h2 class="font-bold text-slate-800 dark:text-white">Add New Value</h2>
                </div>
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.attributes.values.store', $attribute) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Value</label>
                            <input type="text" name="value" required placeholder="e.g. Small, Extra Large"
                                class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 transition-all dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Color Code <span class="text-slate-400 normal-case font-normal ml-1">(Optional)</span></label>
                            <div class="flex gap-2">
                                <div class="relative w-11 h-11 shrink-0">
                                    <input type="color" id="color-picker" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                    <div id="picker-preview" class="w-full h-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 flex items-center justify-center">
                                        <div class="w-6 h-6 rounded-full border border-slate-200 dark:border-slate-600 bg-transparent"></div>
                                    </div>
                                </div>
                                <input type="text" name="color_code" id="color-code" placeholder="#FFFFFF"
                                    class="flex-1 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-orange-500 transition-all dark:text-white uppercase">
                            </div>
                        </div>
                        <button class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-2.5 px-4 rounded-xl transition-all shadow-sm shadow-orange-200 dark:shadow-none">
                            Add Value
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const picker = document.getElementById('color-picker');
            const code = document.getElementById('color-code');
            const preview = document.querySelector('#picker-preview div');

            if (picker && code) {
                picker.addEventListener('input', () => {
                    const val = picker.value.toUpperCase();
                    code.value = val;
                    if (preview) preview.style.backgroundColor = val;
                });

                code.addEventListener('input', () => {
                    let val = code.value;
                    if (!val.startsWith('#')) val = '#' + val;
                    if (/^#[0-9A-F]{6}$/i.test(val)) {
                        picker.value = val;
                        if (preview) preview.style.backgroundColor = val;
                    }
                });
            }
        });
    </script>
@endsection
