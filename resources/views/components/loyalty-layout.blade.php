{{-- Customer screens (loyalty, survey, draw). The business's own logo and colours; the ASTREA name stays small at the bottom. --}}
@props(['business', 'colors', 'logo' => null, 'title', 'js' => true])
@php $ar = app()->getLocale() === 'ar'; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
    <title>{{ $title }} — {{ $business->label }}</title>
    <meta name="theme-color" content="{{ $colors['background'] }}">
    <link rel="icon" href="{{ $logo ? route('media.show', $logo) : asset('favicon.ico') }}">
    @if (request()->routeIs('loyalty.show'))<link rel="manifest" href="{{ route('loyalty.manifest', $business->slug) }}"><link rel="apple-touch-icon" href="{{ $logo ? route('media.show', $logo) : asset('brand/app-192.png') }}"><meta name="apple-mobile-web-app-title" content="{{ $business->label }}">@endif
    @vite($js ? ['resources/css/loyalty.css', 'resources/js/loyalty.js'] : ['resources/css/loyalty.css'])
    <style>:root { --bg: {{ $colors['background'] }}; --fg: {{ $colors['text'] }}; --ac: {{ $colors['accent'] }}; }</style>
</head>
<body>
<div class="top"><a href="{{ request()->url() }}?lang={{ $ar ? 'en' : 'ar' }}" lang="{{ $ar ? 'en' : 'ar' }}">{{ $ar ? 'English' : 'العربية' }}</a></div>
<main class="wrap">
    <div class="logo">
        @if ($logo)<img src="{{ route('media.show', $logo) }}" alt="{{ $business->label }}">@else<span class="logo-text">{{ mb_substr($business->label, 0, 1) }}</span>@endif
    </div>
    <p class="eyebrow">{{ $business->label }}</p>
    {{ $slot }}
    <p class="foot">{{ __('page.public.powered') }}</p>
</main>
</body>
</html>
