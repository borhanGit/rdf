@props(['title' => 'Star customer', 'size' => 'md'])

@php
    $badge = [
        'sm' => 'w-4 h-4 -top-0.5 -right-0.5',
        'md' => 'w-4 h-4 -top-0.5 -right-0.5',
        'lg' => 'w-5 h-5 -top-0.5 -right-0.5',
    ][$size] ?? 'w-4 h-4 -top-0.5 -right-0.5';

    $icon = 'w-2.5 h-2.5';
@endphp

<span class="absolute {{ $badge }} inline-flex items-center justify-center rounded-full bg-gradient-to-br from-amber-400 to-yellow-500 text-white shadow-sm ring-1.5 ring-white dark:ring-slate-900" title="{{ $title }}">
    <svg class="{{ $icon }}" fill="currentColor" viewBox="0 0 24 24"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
</span>
