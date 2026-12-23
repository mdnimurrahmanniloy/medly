@props(['color' => 'slate'])
@php
    $colors = [
        'green' => 'bg-green-50 text-green-700 ring-green-200',
        'red' => 'bg-red-50 text-red-700 ring-red-200',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'blue' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'teal' => 'bg-teal-50 text-teal-700 ring-teal-200',
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex whitespace-nowrap items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ' . ($colors[$color] ?? $colors['slate'])]) }}>{{ $slot }}</span>
