@props(['name'])
@php
    // Use the default size only when the caller gives no size of its own.
    $size = $attributes->has('class') ? '' : 'h-5 w-5';
@endphp
<svg {{ $attributes->merge(['class' => $size]) }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@if ($name === 'home')
    <path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>
@elseif ($name === 'users')
    <circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17" cy="9" r="2.4"/><path d="M16.5 14.2c2.7.2 4.5 2.4 4.5 5.8"/>
@elseif ($name === 'heart')
    <path d="M12 21C5 16.5 2.5 12.5 2.5 8.8 2.5 6.2 4.5 4.5 6.8 4.5c1.8 0 3.5 1 5.2 3.1 1.7-2.1 3.4-3.1 5.2-3.1 2.3 0 4.3 1.7 4.3 4.3C21.5 12.5 19 16.5 12 21z"/>
@elseif ($name === 'clipboard')
    <rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 4h6v3H9z"/><path d="M9 12h6M9 16h4"/>
@elseif ($name === 'calendar')
    <rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>
@elseif ($name === 'pill')
    <rect x="2.5" y="8.5" width="19" height="7" rx="3.5" transform="rotate(-45 12 12)"/><path d="M12 8.5v7" transform="rotate(-45 12 12)"/>
@elseif ($name === 'file')
    <path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M9.5 12h5M9.5 16h5"/>
@elseif ($name === 'activity')
    <path d="M3 12h4l2.5-6 4 12 2.5-6H21"/>
@elseif ($name === 'bell')
    <path d="M6 9a6 6 0 0 1 12 0c0 5 2 6.5 2 6.5H4S6 14 6 9z"/><path d="M10 19a2 2 0 0 0 4 0"/>
@elseif ($name === 'clock')
    <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
@elseif ($name === 'shield')
    <path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>
@elseif ($name === 'stethoscope')
    <path d="M6 3v6a4 4 0 0 0 8 0V3"/><path d="M10 13v2a5 5 0 0 0 10 0v-2"/><circle cx="20" cy="11" r="2"/>
@elseif ($name === 'plus')
    <path d="M12 5v14M5 12h14"/>
@elseif ($name === 'pencil')
    <path d="M4 20l4-1 11-11-3-3L5 16z"/><path d="M14 7l3 3"/>
@elseif ($name === 'trash')
    <path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>
@elseif ($name === 'eye')
    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>
@elseif ($name === 'download')
    <path d="M12 4v11M7.5 11L12 15.5 16.5 11M5 20h14"/>
@elseif ($name === 'upload')
    <path d="M12 16V5M7.5 9L12 4.5 16.5 9M5 20h14"/>
@elseif ($name === 'check')
    <path d="M5 13l4 4L19 7"/>
@elseif ($name === 'x')
    <path d="M6 6l12 12M18 6L6 18"/>
@elseif ($name === 'warning')
    <path d="M12 4L2.5 20h19z"/><path d="M12 10v5M12 17.5v.5"/>
@elseif ($name === 'search')
    <circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>
@elseif ($name === 'logout')
    <path d="M9 4H5v16h4M15 8l4 4-4 4M19 12H9"/>
@elseif ($name === 'user')
    <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/>
@elseif ($name === 'menu')
    <path d="M4 6h16M4 12h16M4 18h16"/>
@elseif ($name === 'inbox')
    <path d="M3 13l3-8h12l3 8v6H3z"/><path d="M3 13h5l1 2h6l1-2h5"/>
@elseif ($name === 'info')
    <circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.5"/>
@elseif ($name === 'cross')
    <path d="M10 4h4v6h6v4h-6v6h-4v-6H4v-4h6z"/>
@elseif ($name === 'arrow-right')
    <path d="M5 12h14M13 6l6 6-6 6"/>
@elseif ($name === 'lock')
    <rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>
@elseif ($name === 'flask')
    <path d="M9 3h6M10 3v6l-5.5 9.5A2 2 0 0 0 6.2 21h11.6a2 2 0 0 0 1.7-2.5L14 9V3"/><path d="M7.5 15h9"/>
@elseif ($name === 'syringe')
    <path d="M15 4l5 5M13 6l5 5M9 10l6-6 5 5-6 6z"/><path d="M9 10L4 15l-1 5 5-1 5-5M7 13l4 4"/>
@elseif ($name === 'share')
    <circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.2 10.8l7.6-3.6M8.2 13.2l7.6 3.6"/>
@elseif ($name === 'qr')
    <rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 14h2v2h-2zM18 14h2M14 18h2M18 18h2v2"/>
@elseif ($name === 'alarm')
    <circle cx="12" cy="13" r="7"/><path d="M12 9v4l2.5 1.5M4 5l3-2M20 5l-3-2"/>
@elseif ($name === 'link')
    <path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>
@elseif ($name === 'timeline')
    <path d="M9 3v18"/><circle cx="9" cy="7" r="2.5"/><circle cx="9" cy="17" r="2.5"/><path d="M13 7h7M13 17h7"/>
@elseif ($name === 'chart')
    <path d="M4 4v16h16"/><path d="M7 15l4-5 3 3 5-7"/>
@elseif ($name === 'moon')
    <path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/>
@elseif ($name === 'sun')
    <circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"/>
@endif
</svg>
