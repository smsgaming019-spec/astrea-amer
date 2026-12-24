<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" data-show-password="{{ __('astrea.show_password') }}" data-hide-password="{{ __('astrea.hide_password') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#161314">
    <title>{{ $title ?? 'ASTREA' }} — ASTREA</title>
    <x-brand.head />
    @vite(['resources/css/app.css', 'resources/js/auth.js'])
</head>
{{-- Sign-in, password and renewal screens: black satin folding slowly behind a dark glass card, gold mark on top. --}}
<body class="auth" {{ request()->routeIs('account.*') ? '' : (request()->routeIs('password.confirm*') ? 'data-back-skip' : 'data-back-reset') }}>
<div class="auth-bg" data-auth-silk aria-hidden="true"></div>
<div class="auth-veil" aria-hidden="true"></div>

<header class="auth-top">
    @unless (request()->routeIs('renewal*'))
        <x-back class="back-btn--auth" :href="request()->routeIs('account.*', 'password.confirm*') ? route('home') : (request()->routeIs('login') ? route('site.home').(app()->getLocale() === 'ar' ? '?lang=ar' : '') : route('login'))" />
    @endunless
    <form method="POST" action="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
        @csrf
        <button type="submit" class="link">{{ __('astrea.language') }}</button>
    </form>
</header>

<main @class(['auth-card', 'auth-card--wide' => $wide ?? false])>
    <x-brand.logo tone="gold" class="auth-mark" />
    <h1>{{ $title ?? '' }}</h1>
    <p class="purpose">{{ $purpose ?? '' }}</p>

    @if (session('status'))
        <div class="status" role="status">{{ session('status') }}</div>
    @endif

    {{ $slot }}
</main>
@php($legalLang = app()->getLocale() === 'ar' ? '?lang=ar' : '')
<nav class="auth-legal" aria-label="{{ __('web.legal.privacy_nav') }}, {{ __('web.legal.terms_nav') }}">
    <a href="{{ route('site.privacy').$legalLang }}">{{ __('web.legal.privacy_nav') }}</a>
    <a href="{{ route('site.terms').$legalLang }}">{{ __('web.legal.terms_nav') }}</a>
</nav>
<script>
    // Loading state: disable submit buttons while a form is sending (prevents double submits).
    document.addEventListener('submit', function (e) {
        var b = e.target.querySelector('button[type=submit]');
        var msg = e.target.dataset.confirm;
        if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
        if (b) { b.disabled = true; b.dataset.label = b.textContent; b.textContent = @json(__('astrea.loading')); }
        document.documentElement.dataset.busy = '1'; // the logo's wrapper breathes while sending
    }, true);
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            delete document.documentElement.dataset.busy;
            document.querySelectorAll('button[disabled][data-label]').forEach(function (b) { b.disabled = false; b.textContent = b.dataset.label; });
        }
    });
</script>
</body>
</html>
