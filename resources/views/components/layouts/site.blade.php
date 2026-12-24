@props(['title', 'description' => null, 'ogDescription' => null, 'page' => 'home', 'embed' => false])
@php
    // Public website, new design (owner decision 2026-12-19). Sessionless; Arabic with ?lang=ar.
    $ar = app()->getLocale() === 'ar';
    $other = $ar ? 'en' : 'ar';
    $switchUrl = url()->current().($other === 'ar' ? '?lang=ar' : '');
    $current = request()->route()?->getName();
    // The scripts pick each page's own moment by this name.
    $jsPage = ['home' => 'index', 'how' => 'how-it-works'][$page] ?? $page;
    $menu = ['home' => 'site.home', 'products' => 'site.products', 'how' => 'site.how', 'bundles' => 'site.bundles', 'demos' => 'site.demos', 'about' => 'site.about', 'faq' => 'site.faq', 'contact' => 'site.contact'];
    $desc = $description ?? __('web.meta_description');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}" class="no-js" data-page="{{ $jsPage }}" data-retention="{{ (int) config('astrea.retention_months') }}" @if($embed) data-embed @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $desc }}">
    <link rel="canonical" href="{{ url()->current().($ar ? '?lang=ar' : '') }}">
    <link rel="alternate" hreflang="en" href="{{ url()->current() }}">
    <link rel="alternate" hreflang="ar" href="{{ url()->current() }}?lang=ar">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $ogDescription ?? $desc }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="ASTREA">
    <meta property="og:image" content="{{ asset('brand/astrea-logo-gold.png') }}">
    <meta property="og:image:alt" content="{{ __('web.og_alt') }}">
    <meta name="theme-color" content="#ffffff">
    <meta name="color-scheme" content="light">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    @unless ($ar)
        <link rel="preload" href="/assets/fonts/instrument-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    @endunless
    <script>
        /* Before first paint: JS flag and reduced motion. */
        (function (d) {
            var c = d.classList;
            c.remove('no-js'); c.add('js');
            if (matchMedia('(prefers-reduced-motion: reduce)').matches) c.add('still');
        })(document.documentElement);
    </script>
    <script type="application/json" id="site-strings">@json(trans('webjs'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)</script>
    @vite(['resources/css/site.css', 'resources/js/site.js'])
    @stack('head')
</head>
<body id="top">
@include('site.partials.sprite')
{{-- The 3D background behind every page (fixed, never takes a click):
     tiles and card on the homepage, gold points on How it works, the
     showroom on Products, black satin elsewhere. Without WebGL the page
     keeps its plain dark surfaces. --}}
@unless ($embed)
<div class="stage" data-stage aria-hidden="true"></div>
@endunless
<a class="skip" href="#main">{{ __('web.skip') }}</a>
@unless ($embed)
<header class="nav" data-nav>
    <a class="nav__brand" href="{{ site_url('site.home') }}" aria-label="{{ __('web.home_label') }}">
        <svg class="mark" aria-hidden="true" focusable="false"><use href="#mark"/></svg>
        <span class="nav__word" aria-hidden="true">ASTREA</span>
    </a>
    @unless ($current === 'site.home')
        <x-back class="back-btn--site" :href="site_url('site.home')" />
    @endunless
    <div class="nav__actions">
        <a class="nav__lang" href="{{ $switchUrl }}" hreflang="{{ $other }}" lang="{{ $other }}">{{ __('web.language') }}</a>
        <a class="nav__signin" href="{{ route('login') }}">{{ __('web.sign_in') }}</a>
        <button class="nav__toggle" type="button" aria-expanded="false" aria-controls="menu" data-menu-toggle>
            <span class="nav__label" data-menu-label>{{ __('web.menu') }}</span>
            <span class="nav__icon" aria-hidden="true"><i></i><i></i></span>
        </button>
    </div>
</header>
<div class="menu" id="menu" hidden data-menu>
    <div class="menu__bg" data-menu-bg></div>
    <div class="menu__inner">
        <nav aria-label="{{ __('web.nav_label') }}">
            <ul class="menu__list">
                @foreach ($menu as $key => $route)
                    <li><a href="{{ site_url($route) }}" @if ($current === $route || ($route === 'site.demos' && $current === 'site.demo')) aria-current="page" @endif><span class="menu__mask"><span class="menu__name">{{ __('web.nav.'.$key) }}</span></span><svg class="menu__arrow" aria-hidden="true" focusable="false"><use href="#i-arrow"/></svg></a></li>
                @endforeach
            </ul>
        </nav>
        <div class="menu__foot">
            <a class="btn btn--sm" href="{{ route('login') }}">{{ __('web.sign_in') }}</a>
            <a class="link" href="{{ site_url('site.contact') }}">{{ __('web.talk') }}</a>
            <a class="link" href="{{ $switchUrl }}" hreflang="{{ $other }}" lang="{{ $other }}">{{ __('web.language') }}</a>
        </div>
    </div>
</div>
@endunless

<main id="main" tabindex="-1">
    {{ $slot }}
</main>

@unless ($embed)
<footer class="footer t-ink t-deep" data-theme="dark">
    <div class="wrap">
        <div class="footer__top">
            <div class="footer__brand">
                <p class="footer__line">{{ __('web.footer.line') }}</p>
                <a class="btn" href="{{ site_url('site.contact') }}" data-magnetic><span>{{ __('web.talk') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
            </div>
            <div>
                <h2>{{ __('web.footer.product') }}</h2>
                <ul>
                    <li><a href="{{ site_url('site.products') }}">{{ __('web.nav.products') }}</a></li>
                    <li><a href="{{ site_url('site.how') }}">{{ __('web.nav.how') }}</a></li>
                    <li><a href="{{ site_url('site.how') }}#nfc-technology">{{ __('web.nav.nfc') }}</a></li>
                    <li><a href="{{ site_url('site.bundles') }}#features">{{ __('web.nav.features') }}</a></li>
                </ul>
            </div>
            <div>
                <h2>{{ __('web.footer.business') }}</h2>
                <ul>
                    <li><a href="{{ site_url('site.bundles') }}">{{ __('web.nav.bundles') }}</a></li>
                    <li><a href="{{ site_url('site.demos') }}">{{ __('web.nav.demos') }}</a></li>
                    <li><a href="{{ route('login') }}">{{ __('web.sign_in') }}</a></li>
                </ul>
            </div>
            <div>
                <h2>{{ __('web.footer.astrea') }}</h2>
                <ul>
                    <li><a href="{{ site_url('site.about') }}">{{ __('web.nav.about') }}</a></li>
                    <li><a href="{{ site_url('site.faq') }}">{{ __('web.nav.faq') }}</a></li>
                    <li><a href="{{ site_url('site.contact') }}">{{ __('web.nav.contact') }}</a></li>
                    <li><a href="{{ site_url('site.privacy') }}">{{ __('web.legal.privacy_nav') }}</a></li>
                    <li><a href="{{ site_url('site.terms') }}">{{ __('web.legal.terms_nav') }}</a></li>
                    <li><a href="{{ $switchUrl }}" hreflang="{{ $other }}" lang="{{ $other }}">{{ __('web.language') }}</a></li>
                </ul>
            </div>
        </div>
        <svg class="footer__word" viewBox="0 0 1200 300" role="img" aria-label="ASTREA" data-word>
            <g class="fw__guides">
                <path pathLength="1" d="M0 262H1200"/>
                <path pathLength="1" d="M0 82H1200"/>
                <path pathLength="1" d="M0 30V290M1200 30V290" stroke-dasharray="4 6"/>
            </g>
            <text class="fw__label" x="0" y="20">{{ __('web.footer.cap') }}</text>
            <text class="fw__label" x="1200" y="20" text-anchor="end">85.6 × 54 MM</text>
            <text class="fw__label" x="0" y="292">{{ __('web.footer.baseline') }}</text>
            <text class="fw__text" x="0" y="262" textLength="1200" lengthAdjust="spacingAndGlyphs">ASTREA</text>
        </svg>
        <div class="footer__bottom">
            <p>{{ __('web.footer.rights', ['year' => now()->year]) }}</p>
            <a class="totop" href="#top"><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg><span>{{ __('web.footer.top') }}</span></a>
        </div>
    </div>
</footer>
@endunless
</body>
</html>
