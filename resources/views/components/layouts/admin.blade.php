@props(['title', 'purpose' => null])
@php
    // Grouped by job: daily work first, then money, then the catalogue, then the system.
    $groups = [
        null => [
            ['admin.home', 'nav_overview', $navCounts['attention'] ?? 0],
        ],
        'nav_group_clients' => [
            ['admin.businesses.index', 'nav_businesses', null],
            ['admin.websites.index', 'nav_websites', null],
            ['admin.accounts.index', 'nav_accounts', null],
            ['admin.nfc.index', 'nav_nfc', null],
        ],
        'nav_group_billing' => [
            ['admin.requests.index', 'nav_requests', $navCounts['requests'] ?? 0],
            ['admin.subscriptions.index', 'nav_subscriptions', null],
            ['admin.invoices.index', 'nav_invoices', null],
            ['admin.prices.index', 'nav_prices', null],
        ],
        'nav_group_catalogue' => [
            ['admin.bundles.index', 'nav_bundles', null],
            ['admin.themes.index', 'nav_themes', null],
        ],
        'nav_group_system' => [
            ['admin.notifications.index', 'nav_notifications', $navCounts['notifications'] ?? 0],
            ['admin.activity.index', 'nav_activity', null],
            ['admin.system.health', 'nav_health', null],
            ['admin.system.backups', 'nav_backups', null],
        ],
    ];
    $isActive = fn ($route) => request()->routeIs(str_replace('.index', '', $route).'*') && ($route !== 'admin.home' || request()->routeIs('admin.home'));
    $rtl = app()->getLocale() === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" data-loading="{{ __('astrea.loading') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#f3f3f1">
    <title>{{ $title }} — ASTREA</title>
    <x-brand.head />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:start-3 focus:z-50 btn">{{ __('admin.skip') }}</a>
<div class="lg:grid lg:grid-cols-[15rem_1fr] min-h-screen">
    {{-- Navigation: a light rail on large screens, a menu that opens from the top bar on phones. --}}
    <aside class="bg-mist lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto lg:border-e lg:border-rule">
        <div class="flex items-center justify-between gap-3 px-5 py-4 lg:py-6">
            <a href="{{ route('admin.home') }}" class="no-underline inline-flex items-center gap-3" aria-label="ASTREA — {{ __('admin.nav_overview') }}">
                <x-brand.logo variant="symbol" tone="ink" />
                <span class="text-[12px] tracking-[0.32em] font-semibold">ASTREA</span>
            </a>
            <button type="button" class="btn btn-quiet btn-sm lg:hidden" aria-expanded="false" aria-controls="admin-nav" data-nav-toggle>{{ __('admin.menu') }}</button>
        </div>
        <nav id="admin-nav" class="hidden lg:block px-3 pb-6" aria-label="{{ __('admin.nav_label') }}" data-nav>
            @foreach ($groups as $group => $items)
                @if ($group)<p class="section-label px-3 mt-5 mb-1.5">{{ __('admin.'.$group) }}</p>@endif
                <ul class="space-y-0.5">
                    @foreach ($items as [$route, $label, $count])
                        @php $active = $isActive($route); @endphp
                        <li>
                            <a href="{{ route($route) }}" @class(['flex items-center justify-between gap-2 rounded-[var(--radius-s)] px-3 py-2 no-underline text-[13.5px] transition-colors', 'bg-paper text-ink font-semibold shadow-[0_1px_2px_rgb(20_18_19/0.06)]' => $active, 'text-graphite hover:bg-paper/70 hover:text-ink' => ! $active]) @if($active) aria-current="page" @endif>
                                <span>{{ __('admin.'.$label) }}</span>
                                @if ($count)<span class="min-w-5 h-5 px-1.5 rounded-full bg-ink text-paper text-[11px] grid place-items-center tabular-nums">{{ $count }}</span>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>
    </aside>

    <div class="min-w-0">
        <header class="sticky top-0 z-30 bg-paper/90 backdrop-blur border-b border-rule">
            <div class="flex flex-wrap items-center gap-3 justify-between px-5 lg:px-10 py-3">
                <form action="{{ route('admin.search') }}" method="GET" role="search" class="flex-1 min-w-[12rem] max-w-md">
                    <label class="sr-only" for="global-search">{{ __('admin.search') }}</label>
                    <input id="global-search" name="q" type="search" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}" placeholder="{{ __('admin.search_placeholder') }}" class="input py-2">
                </form>
                <div class="flex items-center gap-4 text-[13px]">
                    <form method="POST" action="{{ route('locale', $rtl ? 'en' : 'ar') }}">@csrf<button type="submit" class="linkbtn" lang="{{ $rtl ? 'en' : 'ar' }}">{{ __('astrea.language') }}</button></form>
                    <a href="{{ route('account.security') }}" class="hidden sm:inline">{{ auth()->user()->name }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="linkbtn">{{ __('astrea.sign_out') }}</button></form>
                </div>
            </div>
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
