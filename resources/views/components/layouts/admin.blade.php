@props(['title', 'purpose' => null, 'theme' => 'night'])
@php
    // Grouped by job: daily work first, then money, then the catalogue, then the system.
    $groups = [
        null => [
            ['admin.home', 'nav_overview', $navCounts['attention'] ?? 0, 'grid'],
        ],
        'nav_group_clients' => [
            ['admin.businesses.index', 'nav_businesses', null, 'building'],
            ['admin.websites.index', 'nav_websites', null, 'globe'],
            ['admin.accounts.index', 'nav_accounts', null, 'key'],
            ['admin.nfc.index', 'nav_nfc', null, 'qr'],
        ],
        'nav_group_billing' => [
            ['admin.requests.index', 'nav_requests', $navCounts['requests'] ?? 0, 'inbox'],
            ['admin.subscriptions.index', 'nav_subscriptions', null, 'refresh'],
            ['admin.invoices.index', 'nav_invoices', null, 'receipt'],
            ['admin.prices.index', 'nav_prices', null, 'coin'],
        ],
        'nav_group_catalogue' => [
            ['admin.bundles.index', 'nav_bundles', null, 'layers'],
            ['admin.themes.index', 'nav_themes', null, 'palette'],
        ],
        'nav_group_system' => [
            ['admin.notifications.index', 'nav_notifications', $navCounts['notifications'] ?? 0, 'bell'],
            ['admin.activity.index', 'nav_activity', null, 'activity'],
            ['admin.system.health', 'nav_health', null, 'heart'],
            ['admin.system.backups', 'nav_backups', null, 'archive'],
        ],
    ];
    $isActive = fn ($route) => request()->routeIs(str_replace('.index', '', $route).'*') && ($route !== 'admin.home' || request()->routeIs('admin.home'));
    $rtl = app()->getLocale() === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" @if($theme === 'night') class="night" @endif data-loading="{{ __('astrea.loading') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#141213">
    <title>{{ $title }} — ASTREA</title>
    <x-brand.head />
    {{-- Motion is armed before first paint only when the visitor allows it (no flash, no hidden content without JS). --}}
    <script>if (!matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('motion');</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:start-3 focus:z-50 btn">{{ __('admin.skip') }}</a>
<div class="lg:grid lg:grid-cols-[15rem_1fr] min-h-screen">
    {{-- Navigation: an Ink Black rail with the gold mark on large screens, a menu that opens from the top bar on phones. --}}
    <aside class="chrome lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto">
        <div class="flex items-center justify-between gap-3 px-5 py-4 lg:py-6">
            <a href="{{ route('admin.home') }}" class="no-underline inline-flex items-center gap-3" aria-label="ASTREA — {{ __('admin.nav_overview') }}">
                <x-brand.logo variant="symbol" tone="gold" />
                <span class="text-[12px] tracking-[0.32em] font-semibold text-ivory">ASTREA</span>
            </a>
            <button type="button" class="btn btn-on-ink btn-sm lg:hidden" aria-expanded="false" aria-controls="admin-nav" data-nav-toggle>{{ __('admin.menu') }}</button>
        </div>
        <div class="nav-backdrop lg:hidden" data-nav-close aria-hidden="true"></div>
        <nav id="admin-nav" class="hidden lg:block px-3 pb-6" aria-label="{{ __('admin.nav_label') }}" data-nav>
            <div class="nav-head lg:hidden"><span class="nav-head__title">{{ __('admin.menu') }}</span><button type="button" class="nav-close" data-nav-close>{{ __('admin.close_menu') }} <span aria-hidden="true">✕</span></button></div>
            @foreach ($groups as $group => $items)
                @if ($group)<p class="section-label chrome-label px-3 mt-5 mb-1.5">{{ __('admin.'.$group) }}</p>@endif
                <ul class="space-y-0.5">
                    @foreach ($items as [$route, $label, $count, $icon])
                        @php $active = $isActive($route); @endphp
                        <li>
                            <a href="{{ route($route) }}" @class(['chrome-link', 'is-on' => $active]) @if($active) aria-current="page" @endif>
                                <span class="inline-flex items-center gap-2.5 min-w-0"><x-icon :name="$icon" /><span class="truncate">{{ __('admin.'.$label) }}</span></span>
                                @if ($count)<span class="chrome-count">{{ $count }}</span>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>
    </aside>

    <div class="min-w-0">
        <header class="glass-bar topbar sticky top-0 z-30">
            <div class="flex items-center gap-3 sm:gap-4 justify-between px-5 lg:px-10 py-3">
                <form action="{{ route('admin.search') }}" method="GET" role="search" class="topbar__search flex-1 min-w-0 max-w-md">
                    <label class="sr-only" for="global-search">{{ __('admin.search') }}</label>
                    <x-icon name="search" :size="17" class="topbar__glass" />
                    <input id="global-search" name="q" type="search" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}" placeholder="{{ __('admin.search_placeholder') }}" class="input topbar__input">
                </form>
                <div class="topbar__tools flex items-center gap-1.5 sm:gap-2">
                    <form method="POST" action="{{ route('locale', $rtl ? 'en' : 'ar') }}">@csrf<button type="submit" class="topbar__pill" lang="{{ $rtl ? 'en' : 'ar' }}"><x-icon name="globe" :size="15" /><span>{{ __('astrea.language') }}</span></button></form>
                    <a href="{{ route('account.security') }}" class="topbar__me" title="{{ auth()->user()->name }}"><span class="topbar__avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span class="hidden md:inline truncate max-w-[10rem]">{{ auth()->user()->name }}</span></a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="topbar__pill topbar__pill--out"><x-icon name="logout" :size="15" /><span class="hidden sm:inline">{{ __('astrea.sign_out') }}</span><span class="sr-only sm:hidden">{{ __('astrea.sign_out') }}</span></button></form>
                </div>
            </div>
            <span class="topbar__line" aria-hidden="true"></span>
        </header>

        <main id="main" class="px-5 lg:px-10 py-8 lg:py-10 max-w-[80rem] rise">
            <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
                <div class="min-w-0">
                    <h1 class="page-title">{{ $title }}</h1>
                    @if ($purpose)<p class="page-purpose">{{ $purpose }}</p>@endif
                </div>
                @isset($actions)<div class="flex flex-wrap gap-2">{{ $actions }}</div>@endisset
            </div>

            @if (session('success'))
                <div class="flash flash-success" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="flash flash-error" role="alert">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="flash flash-error" role="alert">
                    {{ __('admin.fix_errors') }}
                    @if ($errors->hasAny(['status', 'reason', 'bundle_id', 'price_id', 'subscription_id', 'expires_at']))
                        <span class="block mt-1">{{ $errors->first() }}</span>
                    @endif
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>

<dialog id="confirm-dialog" class="confirm">
    <form method="dialog" class="p-6">
        <p class="section-label">{{ __('admin.please_confirm') }}</p>
        <p data-confirm-text class="mt-3 text-[15px] whitespace-pre-line"></p>
        <div class="mt-6 flex gap-2 justify-end">
            <button value="no" class="btn btn-quiet">{{ __('admin.cancel') }}</button>
            <button value="yes" class="btn">{{ __('admin.confirm') }}</button>
        </div>
    </form>
</dialog>
</body>
</html>
