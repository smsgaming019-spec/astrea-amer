{{-- ASTREA Staff: the counter screen. The customer taps, a request appears here, one press gives the point. --}}
@php $rtl = app()->getLocale() === 'ar'; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" class="night" data-loading="{{ __('astrea.loading') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#231F20">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <meta name="apple-mobile-web-app-title" content="ASTREA Staff">
    <title>{{ __('loyalty.staff.title') }}</title>
    <link rel="manifest" href="{{ route('staff.manifest') }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('brand/app-192.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="staff bg-canvas">
<header class="staff-top">
    <span class="staff-logo">@if ($logo)<img src="{{ route('media.show', $logo) }}" alt="">@else{{ mb_substr($business->label, 0, 1) }}@endif</span>
    <span class="min-w-0"><strong class="block truncate">{{ $business->label }}</strong><span class="block truncate text-mute">{{ $user->name }}</span></span>
    <form method="POST" action="{{ route('locale', $rtl ? 'en' : 'ar') }}">@csrf<button type="submit" class="linkbtn" lang="{{ $rtl ? 'en' : 'ar' }}">{{ __('astrea.language') }}</button></form>
</header>
<main id="main" class="staff-main">
    <h1 class="sr-only">{{ __('loyalty.staff.title') }}</h1>
    @if (session('success'))<div class="flash flash-success" role="status">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="flash flash-error" role="alert">{{ session('error') }}</div>@endif
    @if ($r = session('redeem_result'))
        <div @class(['flash', 'flash-success' => $r['status'] === 'redeemed', 'flash-error' => $r['status'] !== 'redeemed']) role="status">{{ __('loyalty.owner.redeem_status.'.$r['status'], ['prize' => $r['prize'], 'name' => $r['customer'], 'code' => $r['code']]) }}</div>
    @endif
    <p class="flash flash-error" data-offline hidden role="alert">{{ __('loyalty.staff.offline') }}</p>

    <section aria-label="{{ __('loyalty.owner.cashier_waiting') }}" data-claims-live="{{ route('staff.claims') }}" data-claims-alert aria-live="polite">
        @include('staff._claims')
    </section>

    <section class="staff-prize" aria-labelledby="prize-h">
        <h2 id="prize-h">{{ __('loyalty.owner.handover_title') }}</h2>
        <form method="POST" action="{{ route('dashboard.loyalty.redeem.store') }}">
            @csrf<input type="hidden" name="screen" value="staff">
            <x-admin.field name="code" :label="__('loyalty.owner.code')" required autocomplete="off" autocapitalize="characters" dir="ltr" class="uppercase tracking-[0.2em] text-[18px]" />
            <button type="submit" class="btn btn-quiet">{{ __('loyalty.owner.redeem') }}</button>
        </form>
    </section>
</main>
<footer class="staff-foot">
    <a href="{{ route('dashboard.home') }}">{{ __('loyalty.staff.dashboard') }}</a>
    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="linkbtn">{{ __('astrea.sign_out') }}</button></form>
</footer>
<x-confirm-dialog />
</body>
</html>
