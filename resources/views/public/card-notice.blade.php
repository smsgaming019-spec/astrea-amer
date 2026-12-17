<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $business?->label ?? 'ASTREA' }}</title>
    @vite(['resources/css/page.css'])
    <style>:root { --bg: #ffffff; --fg: #231f20; --ac: #8a6a32; }</style>
</head>
<body>
<main class="wrap">
    <h1 style="margin-top: 4rem">{{ $business?->label ?? 'ASTREA' }}</h1>
    <div class="rule" aria-hidden="true"></div>
    <p class="intro">{{ $message }}</p>
    @if ($business && $business->status === \App\Enums\BusinessStatus::Active)
        <ul class="links"><li style="--i: 0"><a href="{{ route('page.show', $business->slug) }}">{{ __('nfc.public.open_page') }}</a></li></ul>
    @endif
    <p class="foot">{{ __('page.public.powered') }}</p>
</main>
</body>
</html>
