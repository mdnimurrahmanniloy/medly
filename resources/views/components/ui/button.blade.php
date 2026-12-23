@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button'])
@php
    $base = 'inline-flex items-center justify-center gap-2 font-medium rounded-xl transition duration-150 focus:outline-none focus:ring-2 focus:ring-offset-1 whitespace-nowrap';
    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-5 py-2.5 text-sm',
    ];
    $variants = [
        'primary' => 'm-btn focus:ring-teal-500',
        'secondary' => 'bg-white text-slate-700 ring-1 ring-inset ring-slate-300 hover:bg-slate-50 hover:ring-slate-400 focus:ring-slate-400',
        'danger' => 'bg-white text-red-600 ring-1 ring-inset ring-red-200 hover:bg-red-50 hover:ring-red-300 focus:ring-red-400',
        'warning' => 'bg-white text-amber-700 ring-1 ring-inset ring-amber-200 hover:bg-amber-50 focus:ring-amber-400',
        'success' => 'bg-white text-green-700 ring-1 ring-inset ring-green-200 hover:bg-green-50 focus:ring-green-400',
        'ghost' => 'text-teal-700 hover:bg-teal-50 focus:ring-teal-400',
        'light' => 'm-btn focus:ring-teal-500',
        'glass' => 'bg-white text-slate-800 hover:bg-slate-50 focus:ring-teal-500',
    ];
    $classes = $base . ' ' . $sizes[$size] . ' ' . $variants[$variant];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
