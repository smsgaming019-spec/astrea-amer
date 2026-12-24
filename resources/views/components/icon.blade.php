{{--
    ASTREA line icons (part 6): one consistent set, 24-unit grid, 1.5 stroke, round joins, drawn for ASTREA.
    Decorative by default (aria-hidden); the text next to it carries the meaning.
--}}
@props(['name', 'size' => 16])
@php
    $paths = [
        'grid' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
        'home' => '<path d="M3.5 10.5 12 4l8.5 6.5V20a.5.5 0 0 1-.5.5h-5v-6h-6v6H4a.5.5 0 0 1-.5-.5z"/>',
        'globe' => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.4 2.3 3.6 5.1 3.6 8.5s-1.2 6.2-3.6 8.5M12 3.5C9.6 5.8 8.4 8.6 8.4 12s1.2 6.2 3.6 8.5"/>',
        'qr' => '<rect x="3.5" y="3.5" width="6.5" height="6.5" rx="1"/><rect x="14" y="3.5" width="6.5" height="6.5" rx="1"/><rect x="3.5" y="14" width="6.5" height="6.5" rx="1"/><path d="M14 14h2.5v2.5H14zM20.5 14v1M14 20.5h1M17.5 20.5h3v-3"/>',
        'chart' => '<path d="M3.5 20.5h17M6.5 20.5V12M12 20.5V5.5M17.5 20.5v-6"/>',
        'star' => '<path d="m12 3.8 2.5 5.1 5.6.8-4 3.9 1 5.6-5.1-2.6-5 2.6 1-5.6-4.1-3.9 5.6-.8z"/>',
        'tag' => '<path d="M3.5 12.3V4.5a1 1 0 0 1 1-1h7.8l8.2 8.2-8.8 8.8z"/><circle cx="8" cy="8" r="1.4"/>',
        'message' => '<path d="M4 5.5a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H9.5L5 20v-3.5H5a1 1 0 0 1-1-1z"/><path d="M8 9h8M8 12.5h5"/>',
        'layers' => '<path d="m12 3.5 8.5 4.75L12 13 3.5 8.25z"/><path d="m3.5 12.5 8.5 4.75 8.5-4.75M3.5 16.25 12 21l8.5-4.75"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M15.5 4.6a3.5 3.5 0 0 1 0 6.8M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/>',
        'receipt' => '<path d="M5.5 3.5h13v17l-2.2-1.4-2.1 1.4-2.2-1.4-2.2 1.4-2.1-1.4-2.2 1.4z"/><path d="M9 8.5h6M9 12h6M9 15.5h3"/>',
        'bell' => '<path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 1.5h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>',
        'building' => '<path d="M4.5 20.5v-15a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v15M14.5 9.5h4a1 1 0 0 1 1 1v10M2.5 20.5h19M8 8.5h3M8 12h3M8 15.5h3"/>',
        'key' => '<circle cx="8" cy="15.5" r="4"/><path d="m11 12.5 8.5-8.5M16.5 7l2.5 2.5"/>',
        'inbox' => '<path d="M3.5 13.5 6 5.5h12l2.5 8V19a1 1 0 0 1-1 1h-15a1 1 0 0 1-1-1z"/><path d="M3.5 13.5h4.8l1.2 2.5h5l1.2-2.5h4.8"/>',
        'refresh' => '<path d="M19.5 10.5a7.6 7.6 0 0 0-13.7-3.2L4.5 9M4.5 4.5V9H9M4.5 13.5a7.6 7.6 0 0 0 13.7 3.2l1.3-1.7M19.5 19.5V15H15"/>',
        'coin' => '<circle cx="12" cy="12" r="8.5"/><path d="M14.7 9.4c-.5-.9-1.5-1.4-2.7-1.4-1.6 0-2.8.8-2.8 1.9 0 2.5 5.6 1.3 5.6 4 0 1.1-1.2 2-2.8 2-1.3 0-2.3-.5-2.8-1.4M12 6.5V8M12 16v1.5"/>',
        'palette' => '<path d="M12 3.5a8.5 8.5 0 1 0 0 17c.9 0 1.4-.6 1.4-1.4 0-1.1-.9-1.4-.9-2.3 0-.8.6-1.4 1.4-1.4h2.4a4.2 4.2 0 0 0 4.2-4.2c0-4.3-3.8-7.7-8.5-7.7z"/><circle cx="7.8" cy="11" r="1"/><circle cx="10.5" cy="7.3" r="1"/><circle cx="15" cy="7.8" r="1"/>',
        'activity' => '<path d="M3 12h3.5l2.5-7 5 14 2.5-7H21"/>',
        'heart' => '<path d="M12 19.5s-7.5-4.3-7.5-9.6A4.3 4.3 0 0 1 12 7.2a4.3 4.3 0 0 1 7.5 2.7c0 5.3-7.5 9.6-7.5 9.6z"/>',
        'archive' => '<rect x="3.5" y="4" width="17" height="4.5" rx="1"/><path d="M5 8.5V19a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8.5M10 12.5h4"/>',
        'lock' => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/>',
        'logout' => '<path d="M14.5 4.5h4a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-4M10 16.5 5.5 12 10 7.5M5.5 12h10"/>',
        'phone' => '<path d="M5 4h3.6l1.7 4.4-2.1 1.5a12 12 0 0 0 5.9 5.9l1.5-2.1 4.4 1.7V19a1.5 1.5 0 0 1-1.6 1.5C10.600 20 4 13.400 3.500 5.600A1.500 1.500 0 0 1 5 4z"/>',
        'book' => '<path d="M12 6.500C10.500 5 8 4.500 4 4.500v13.500c4 0 6.500.5 8 2 1.500-1.500 4-2 8-2V4.500c-4 0-6.500.5-8 2zM12 6.500V20"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'icon']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $paths[$name] ?? '' !!}</svg>
