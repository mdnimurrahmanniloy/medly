@props(['icon' => 'inbox', 'title', 'text' => null])
<div class="px-4 py-12 text-center">
    <x-ui.icon :name="$icon" class="m-accent mx-auto h-8 w-8" />
    <h3 class="m-serif mt-4 text-2xl text-slate-900">{{ $title }}</h3>
    @if ($text)
        <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">{{ $text }}</p>
    @endif
    <div class="mt-4 flex justify-center gap-2">
        {{ $slot }}
    </div>
</div>
