@props(['name', 'size' => 'md'])
@php
    $sizes = ['sm' => 'h-8 w-8 text-base', 'md' => 'h-10 w-10 text-xl', 'lg' => 'h-16 w-16 text-3xl'];
@endphp
<span {{ $attributes->merge(['class' => 'hue-' . \App\Support\Section::hueForName($name) . ' m-tint inline-flex shrink-0 items-center justify-center m-serif rounded-full ' . ($sizes[$size] ?? $sizes['md'])]) }}>{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($name, 0, 1)) }}</span>
