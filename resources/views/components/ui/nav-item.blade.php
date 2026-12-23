@props(['href', 'icon', 'active' => false, 'hue' => 'peri'])
<a href="{{ $href }}" @if ($active) aria-current="page" @endif
   @class(['m-nav flex items-center gap-3 rounded-lg px-2.5 py-1.5 text-sm transition', 'is-on' => $active])>
    <x-ui.icon :name="$icon" class="h-[1.125rem] w-[1.125rem] shrink-0" />
    <span>{{ $slot }}</span>
</a>
