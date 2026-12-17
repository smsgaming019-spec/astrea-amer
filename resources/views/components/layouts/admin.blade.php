@props(['title', 'purpose' => null])
@php
    $nav = [
        ['admin.home', 'nav_overview', null],
        ['admin.businesses.index', 'nav_businesses', null],
        ['admin.accounts.index', 'nav_accounts', null],
        ['admin.requests.index', 'nav_requests', $navCounts['requests'] ?? 0],
        ['admin.nfc.index', 'nav_nfc', null],
        ['admin.subscriptions.index', 'nav_subscriptions', null],
        ['admin.invoices.index', 'nav_invoices', null],
        ['admin.bundles.index', 'nav_bundles', null],
        ['admin.prices.index', 'nav_prices', null],
        ['admin.themes.index', 'nav_themes', null],
        ['admin.notifications.index', 'nav_notifications', $navCounts['notifications'] ?? 0],
        ['admin.activity.index', 'nav_activity', null],
        ['admin.system.health', 'nav_health', null],
        ['admin.system.backups', 'nav_backups', null],
    ];
    $rtl = app()->getLocale() === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" data-loading="{{ __('astrea.loading') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} — ASTREA</title>
    <x-brand.head />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
<div class="lg:grid lg:grid-cols-[13.5rem_1fr] min-h-screen">
    <aside class="bg-ink text-paper px-5 py-5 lg:py-7 lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto">
        <a href="{{ route('admin.home') }}" class="no-underline inline-block" aria-label="ASTREA — {{ __('admin.nav_overview') }}">
            <x-brand.logo />
        </a>
        <nav class="mt-8 hidden lg:block" aria-label="{{ __('admin.nav_label') }}">
            <ul class="space-y-0.5">
                @foreach ($nav as [$route, $label, $count])
                    @php $active = request()->routeIs(str_replace('.index', '', $route).'*') && ($route !== 'admin.home' || request()->routeIs('admin.home')); @endphp
                    <li>
                        <a href="{{ route($route) }}" @class(['flex justify-between items-baseline py-1.5 no-underline text-[13px]', 'font-semibold text-paper' => $active, 'text-paper/60 hover:text-paper' => ! $active]) @if($active) aria-current="page" @endif>
                            <span @class(['border-s-2 ps-2', 'border-gold' => $active, 'border-transparent' => ! $active])>{{ __('admin.'.$label) }}</span>
                            @if ($count)<span class="text-[11px] text-gold tabular-nums">{{ $count }}</span>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
        <details class="lg:hidden mt-4">
            <summary class="text-[13px] cursor-pointer text-paper">{{ __('admin.menu') }}</summary>
            <ul class="mt-2 space-y-1">
                @foreach ($nav as [$route, $label, $count])
                    <li><a href="{{ route($route) }}" class="text-[13px] text-paper decoration-paper/40">{{ __('admin.'.$label) }} @if($count)({{ $count }})@endif</a></li>
                @endforeach
            </ul>
        </details>
    </aside>

    <div class="min-w-0">
        <header class="flex flex-wrap items-center gap-4 justify-between border-b border-rule px-5 lg:px-10 py-3">
            <form action="{{ route('admin.search') }}" method="GET" role="search" class="flex-1 max-w-md">
                <label class="sr-only" for="global-search">{{ __('admin.search') }}</label>
                <input id="global-search" name="q" type="search" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}" placeholder="{{ __('admin.search_placeholder') }}" class="input py-1.5 border-rule focus:border-ink">
            </form>
            <div class="flex items-center gap-5 text-[13px]">
                <form method="POST" action="{{ route('locale', $rtl ? 'en' : 'ar') }}">@csrf<button type="submit" class="linkbtn">{{ __('astrea.language') }}</button></form>
                <a href="{{ route('account.security') }}">{{ auth()->user()->name }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="linkbtn">{{ __('astrea.sign_out') }}</button></form>
            </div>
        </header>

        <main class="px-5 lg:px-10 py-8 lg:py-10 max-w-[78rem] rise">
            <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
                <div>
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
        <p data-confirm-text class="mt-3 text-[15px]"></p>
        <div class="mt-6 flex gap-2 justify-end">
            <button value="no" class="btn btn-quiet">{{ __('admin.cancel') }}</button>
            <button value="yes" class="btn">{{ __('admin.confirm') }}</button>
        </div>
    </form>
</dialog>
</body>
</html>
