@props(['title', 'description' => null, 'page' => 'home', 'intro' => false])
@php
    $ar = app()->getLocale() === 'ar';
    $other = $ar ? 'en' : 'ar';
    $nav = ['products' => 'site.products', 'how' => 'site.how', 'bundles' => 'site.bundles', 'demos' => 'site.demos', 'about' => 'site.about', 'faq' => 'site.faq', 'contact' => 'site.contact'];
    $footer = ['products' => 'site.products', 'features' => 'site.features', 'nfc' => 'site.nfc', 'how' => 'site.how', 'bundles' => 'site.bundles', 'demos' => 'site.demos', 'about' => 'site.about', 'faq' => 'site.faq', 'contact' => 'site.contact'];
    $current = request()->route()?->getName();
    $switchUrl = url()->current().($other === 'ar' ? '?lang=ar' : '');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description ?? __('site.meta_description') }}">
    <link rel="canonical" href="{{ url()->current().($ar ? '?lang=ar' : '') }}">
    <link rel="alternate" hreflang="en" href="{{ url()->current() }}">
    <link rel="alternate" hreflang="ar" href="{{ url()->current() }}?lang=ar">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description ?? __('site.meta_description') }}">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ asset('brand/astrea-logo-gold.png') }}">
    <x-brand.head />
    <script>document.documentElement.classList.replace('no-js', 'js');try{if(sessionStorage.getItem('astrea-intro')==='1')document.documentElement.classList.add('intro-seen')}catch(e){}</script>
    @vite(['resources/css/site.css', 'resources/js/site.js'])
    @stack('head')
</head>
<body data-page="{{ $page }}">
<a href="#main" class="skip">{{ __('site.skip') }}</a>

@if ($intro)
    {{-- Opening: the official mark appears (opacity only), one gold arc draws over a baseline, then the curtain lifts.
         Once per visit, skippable, and never shown with reduced motion. --}}
    <div class="intro" data-intro aria-hidden="true">
        <x-brand.logo class="intro-logo" />
        <svg class="intro-arc" viewBox="0 0 240 40"><path d="M2 36 Q 120 -6 238 12" /><line x1="0" y1="39" x2="240" y2="39" /></svg>
        <button type="button" class="intro-skip" data-intro-skip tabindex="-1">{{ __('site.intro_skip') }}</button>
    </div>
@endif

<header class="site-header" data-header>
    <div class="site-header__inner">
        <a href="{{ site_url('site.home') }}" class="site-header__home" aria-label="ASTREA">
            <x-brand.logo variant="symbol" class="site-header__mark" />
            <span class="wordmark">ASTREA</span>
        </a>
        <nav class="site-nav" aria-label="{{ __('site.nav_label') }}" data-nav>
            <ul>
                @foreach ($nav as $key => $route)
                    <li><a href="{{ site_url($route) }}" class="site-nav__link" @if($current === $route || ($route === 'site.demos' && $current === 'site.demo')) aria-current="page" @endif>{{ __('site.nav.'.$key) }}</a></li>
                @endforeach
            </ul>
        </nav>
        <div class="site-header__end">
            <a href="{{ $switchUrl }}" class="site-header__lang" hreflang="{{ $other }}" lang="{{ $other }}">{{ __('site.language') }}</a>
            <a href="{{ route('login') }}" class="btn-site btn-site--gold magnetic" data-magnetic><span>{{ __('site.sign_in') }}</span></a>
            <button type="button" class="site-header__menu" aria-expanded="false" aria-controls="mobile-nav" data-menu-toggle>
                <span class="sr-only">{{ __('site.menu') }}</span><span class="burger" aria-hidden="true"></span>
            </button>
        </div>
    </div>
    <div class="mobile-nav" id="mobile-nav" hidden data-mobile-nav>
        <ul>
            @foreach ($footer as $key => $route)
                <li><a href="{{ site_url($route) }}" @if($current === $route || ($route === 'site.demos' && $current === 'site.demo')) aria-current="page" @endif>{{ __('site.nav.'.$key) }}</a></li>
            @endforeach
            <li><a href="{{ $switchUrl }}" hreflang="{{ $other }}" lang="{{ $other }}">{{ __('site.language') }}</a></li>
        </ul>
    </div>
</header>

<main id="main">
    {{ $slot }}
</main>

<footer class="site-footer">
    <div class="wrap site-footer__grid">
        <div>
            <x-brand.logo class="site-footer__logo" />
            <p class="site-footer__line">{{ __('site.footer_line') }}</p>
        </div>
        <ul class="site-footer__nav">
            @foreach ($footer as $key => $route)
                <li><a href="{{ site_url($route) }}">{{ __('site.nav.'.$key) }}</a></li>
            @endforeach
            <li><a href="{{ route('login') }}">{{ __('site.sign_in') }}</a></li>
        </ul>
    </div>
    <div class="wrap site-footer__base">
        <span>{{ __('site.rights', ['year' => now()->year]) }}</span>
        <a href="{{ $switchUrl }}" hreflang="{{ $other }}" lang="{{ $other }}">{{ __('site.language') }}</a>
    </div>
</footer>
</body>
</html>
