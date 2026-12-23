@props(['padding' => 'p-5'])
<div {{ $attributes->merge(['class' => 'm-card ' . ($padding === 'p-0' ? 'overflow-hidden p-0' : $padding)]) }}>
    {{ $slot }}
</div>
