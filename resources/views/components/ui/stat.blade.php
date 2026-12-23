@props(['label', 'value', 'icon', 'color' => 'teal', 'href' => null, 'note' => null])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if ($href) href="{{ $href }}" @endif class="group flex flex-col border-t border-slate-400 pb-2 pt-3">
    <span class="flex items-start justify-between gap-3 text-sm text-slate-600">
        <span class="{{ $href ? 'group-hover:underline' : '' }}">{{ $label }}</span>
        <x-ui.icon :name="$icon" class="h-[1.125rem] w-[1.125rem] shrink-0" />
    </span>
    <span class="m-serif mt-3 text-5xl leading-none tabular-nums {{ $color === 'red' ? 'text-red-700' : 'text-slate-900' }}">{{ $value }}</span>
    @if ($note)
        <span class="mt-2 text-sm {{ $color === 'red' ? 'text-red-700' : 'text-slate-600' }}">{{ $note }}</span>
    @endif
</{{ $tag }}>
