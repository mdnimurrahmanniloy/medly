@props(['title', 'subtitle' => null])
@php
    $start = \Illuminate\Support\Str::beforeLast($title, ' ');
    $last = $start === $title ? '' : \Illuminate\Support\Str::afterLast($title, ' ');
@endphp
<div class="mb-9 flex flex-wrap items-end justify-between gap-x-10 gap-y-6">
    <div class="min-w-0 max-w-lg">
        <h1 class="text-5xl leading-[1.05] text-slate-900 sm:text-6xl">{{ $start }}@if ($last) <em>{{ $last }}</em>@endif</h1>
        @if ($subtitle)
            <p class="mt-3 text-slate-600">{{ $subtitle }}</p>
        @endif
    </div>
    @if (trim($slot) !== '')
        <div class="flex flex-wrap items-center gap-3 pb-1">{{ $slot }}</div>
    @endif
</div>
