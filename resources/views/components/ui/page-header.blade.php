@props(['title', 'subtitle' => null])
@php
    // The last word of a longer title is set in italics.
    $start = \Illuminate\Support\Str::beforeLast($title, ' ');
    $last = $start === $title ? '' : \Illuminate\Support\Str::afterLast($title, ' ');
@endphp
<div class="mb-8 flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
    <div class="min-w-0">
        <h1 class="text-4xl leading-tight text-slate-900 sm:text-5xl">{{ $start }}@if ($last) <em>{{ $last }}</em>@endif</h1>
        @if ($subtitle)
            <p class="mt-1.5 max-w-2xl text-slate-600">{{ $subtitle }}</p>
        @endif
    </div>
    <div class="flex flex-wrap items-center gap-2 pb-1">
        {{ $slot }}
    </div>
</div>
