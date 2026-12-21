{{-- A small generic line icon for a page link (not brand logos). $icon: one of PageLink::ICONS; "none" draws nothing. --}}
@php
    $paths = [
        'menu' => '<path d="M5 6h14M5 12h14M5 18h9"/>',
        'instagram' => '<rect x="4" y="4" width="16" height="16" rx="4.5"/><circle cx="12" cy="12" r="3.6"/><circle cx="17" cy="7" r=".6" fill="currentColor"/>',
        'tiktok' => '<path d="M14 4v10.5a3.5 3.5 0 1 1-3.5-3.5M14 4c.5 2.6 2.3 4.2 5 4.4"/>',
        'facebook' => '<path d="M14.5 8H16V4.5h-2a4 4 0 0 0-4 4V11H8v3.5h2V20h3.5v-5.5H16l.5-3.5h-3V8.8c0-.5.4-.8 1-.8z"/>',
        'whatsapp' => '<path d="M5 19l1.2-3.6A7.5 7.5 0 1 1 9 18.3z"/>',
        'whatsapp_group' => '<circle cx="9" cy="9" r="3"/><circle cx="16.5" cy="10" r="2.4"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0M14 19a4.6 4.6 0 0 1 7-3.9"/>',
        'google_review' => '<path d="M12 4l2.4 5 5.4.6-4 3.7 1.1 5.3L12 16l-4.9 2.6 1.1-5.3-4-3.7 5.4-.6z"/>',
        'star' => '<path d="M12 4l2.4 5 5.4.6-4 3.7 1.1 5.3L12 16l-4.9 2.6 1.1-5.3-4-3.7 5.4-.6z"/>',
        'maps' => '<path d="M12 20s6-5.4 6-10a6 6 0 0 0-12 0c0 4.6 6 10 6 10z"/><circle cx="12" cy="10" r="2.2"/>',
        'phone' => '<path d="M6.5 4h3l1.5 4-2 1.3a10 10 0 0 0 5.7 5.7L16 13l4 1.5v3a2 2 0 0 1-2.2 2A15.5 15.5 0 0 1 4.5 6.2 2 2 0 0 1 6.5 4z"/>',
        'custom' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
    ];
@endphp
@if (isset($paths[$icon]))<svg class="link-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $paths[$icon] !!}</svg>@endif
