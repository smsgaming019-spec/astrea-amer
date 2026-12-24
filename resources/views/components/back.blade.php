{{-- Small "Back" button (owner request 2026-12-24). href = where it leads without an earlier page; back.js sends it to the page before. --}}
@props(['href' => null])
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'back-btn']) }} data-back>
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19.5 12h-15M10.5 5.5 4 12l6.5 6.5"/></svg>
        <span>{{ __('astrea.back') }}</span>
    </a>
@endif
