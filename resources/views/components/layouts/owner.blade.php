@props(['title', 'purpose' => null])
@php
    $user = auth()->user();
    $business = $ownerBusiness;
    $ent = app(\App\Services\EntitlementService::class);
    $loyaltyOn = $ent->isEnabled($business, 'loyalty_card');
    // Marketing (Bundle Two): link to the first section this user may open.
    $marketingRoute = collect([
        ['dashboard.marketing.offers', 'offers', 'offers.manage'],
        ['dashboard.marketing.events', 'events', 'offers.manage'],
        ['dashboard.marketing.campaigns', 'campaigns', 'campaigns.manage'],
    ])->first(fn ($m) => $ent->isEnabled($business, $m[1]) && $user->hasBusinessPermission($m[2]))[0] ?? null;
    // Reviews & engagement (Bundle Three): first section this user may open.
    $engagementRoute = collect([
        ['dashboard.engagement.reviews', 'google_review', 'page.edit'],
        ['dashboard.engagement.survey', 'survey', 'survey.view'],
        ['dashboard.engagement.draw', 'monthly_draw', 'draw.manage'],
    ])->first(fn ($m) => $ent->isEnabled($business, $m[1]) && $user->hasBusinessPermission($m[2]))[0] ?? null;
    $nav = array_values(array_filter([
        ['dashboard.home', 'nav_home', true, null, 'home'],
        ['dashboard.website.edit', 'nav_page', $user->hasBusinessPermission('page.edit'), null, 'globe'],
        ['dashboard.cards.index', 'nav_cards', $user->hasBusinessPermission('page.edit'), null, 'qr'],
        ['dashboard.analytics', 'nav_analytics', $ent->isEnabled($business, 'analytics') && $user->hasBusinessPermission('analytics.view'), null, 'chart'],
        ['dashboard.loyalty.index', 'nav_loyalty', $loyaltyOn && ($user->isOwner() || collect(['customers.view', 'customers.reset_pin', 'redemptions.redeem', 'prizes.manage', 'fraud.review'])->contains(fn ($p) => $user->hasBusinessPermission($p))), null, 'star'],
        [$marketingRoute ?? 'dashboard.home', 'nav_marketing', $marketingRoute !== null, null, 'tag'],
        [$engagementRoute ?? 'dashboard.home', 'nav_engagement', $engagementRoute !== null, null, 'message'],
        ['dashboard.plans.index', 'nav_plans', true, null, 'layers'],
        ['dashboard.staff.index', 'nav_staff', $user->isOwner(), null, 'users'],
        ['dashboard.billing', 'nav_billing', $user->hasBusinessPermission('billing.view'), null, 'receipt'],
        ['dashboard.notifications.index', 'nav_notifications', true, $unreadCount ?: null, 'bell'],
    ], fn ($i) => $i[2]));
    $rtl = app()->getLocale() === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" class="night" data-loading="{{ __('astrea.loading') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#141213">
    <title>{{ $title }} — {{ $business->label }}</title>
    <x-brand.head />
    {{-- Motion is armed before first paint only when the visitor allows it (no flash, no hidden content without JS). --}}
    <script>if (!matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('motion');</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas" @isset($adminPreview) data-admin-preview @endisset>
@isset($adminPreview)
    <div class="preview-bar" role="region" aria-label="{{ __('admin.dashboard_preview') }}">
        <div class="max-w-[68rem] mx-auto px-5 py-2.5 flex flex-wrap items-center gap-x-6 gap-y-2 text-[12.5px]">
            <span><strong>{{ __('admin.dashboard_preview') }}</strong> · {{ __('admin.dashboard_preview_bar', ['name' => $adminPreview['admin'], 'time' => $adminPreview['ends']->format('H:i').' UTC']) }}</span>
            @if (session('preview_blocked'))<span class="text-danger font-medium" role="alert">{{ session('preview_blocked') }}</span>@endif
            <form method="POST" action="{{ route('admin.dashboard-preview.end') }}" class="ms-auto" data-preview-allow>@csrf<button type="submit" class="linkbtn font-semibold">{{ __('admin.dashboard_preview_end') }}</button></form>
        </div>
    </div>
@endisset
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:start-3 focus:z-50 btn">{{ __('admin.skip') }}</a>
<header class="chrome chrome-glass sticky top-0 z-30">
    <div class="max-w-[68rem] mx-auto px-5 pt-3 sm:pt-4 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('dashboard.home') }}" class="no-underline shrink-0" aria-label="ASTREA — {{ __('owner.nav_home') }}"><x-brand.logo variant="symbol" tone="gold" /></a>
            <span class="h-6 w-px bg-graphite" aria-hidden="true"></span>
            <span class="text-[15px] font-semibold truncate text-ivory">{{ $business->label }}</span>
        </div>
        <div class="flex items-center gap-4 text-[13px] shrink-0">
            <form method="POST" action="{{ route('locale', $rtl ? 'en' : 'ar') }}">@csrf<button type="submit" class="linkbtn" lang="{{ $rtl ? 'en' : 'ar' }}">{{ __('astrea.language') }}</button></form>
            @unless (isset($adminPreview))
            <a href="{{ route('account.security') }}" class="hidden sm:inline">{{ $user->name }}</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="linkbtn">{{ __('astrea.sign_out') }}</button></form>
            @endunless
        </div>
    </div>
    {{-- Sections this user may open. Scrolls sideways on phones; the current one stays in view. --}}
    <nav class="max-w-[68rem] mx-auto px-3 sm:px-4 overflow-x-auto [scrollbar-width:none]" aria-label="{{ __('owner.nav_label') }}" data-owner-nav>
        <ul class="flex gap-1 py-2.5 text-[13.5px] whitespace-nowrap">
            @foreach ($nav as [$route, $label, $show, $count, $icon])
                @php $active = request()->routeIs(preg_replace('/\.(index|edit|offers|events|campaigns|reviews|survey|draw)$/', '', $route).'*') && ($route !== 'dashboard.home' || request()->routeIs('dashboard.home')); @endphp
                <li>
                    <a href="{{ route($route) }}" @class(['chrome-pill', 'is-on' => $active]) @if($active) aria-current="page" @endif>
                        <x-icon :name="$icon" size="15" />{{ __('owner.'.$label) }}@if($count)<span class="chrome-count">{{ $count }}</span>@endif
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
</header>

@if ($plan !== null)
    @php $worst = collect($plan['items'])->pluck('stage')->sortBy(fn ($s) => array_search($s, ['grace', 'warn_3d', 'warn_7d', 'ok']))->first() ?? 'ok'; @endphp
    <div @class(['planbar border-b', 'border-rule bg-wash' => in_array($worst, ['ok', 'warn_7d']), 'border-gold/40 bg-[#fbf6ee]' => in_array($worst, ['warn_3d', 'grace'])]) role="region" aria-label="{{ __('owner.plan_bar') }}">
        <div class="max-w-[68rem] mx-auto px-5 py-2.5 flex flex-wrap gap-x-6 gap-y-1 text-[12.5px]">
            @forelse ($plan['items'] as $item)
                <span @class(['text-signal font-medium' => in_array($item['stage'], ['warn_3d', 'grace'])])>
                    {{ $item['name'] }} ·
                    @if ($item['stage'] === 'grace')
                        {{ __('owner.plan_grace', ['days' => $item['days']]) }}
                    @elseif ($item['days'] === null)
                        {{ __('owner.plan_no_end') }}
                    @else
                        {{ trans_choice('owner.plan_days_left', $item['days'], ['n' => $item['days']]) }}
                    @endif
                </span>
            @empty
                <span class="text-mute">{{ __('owner.plan_none') }}</span>
            @endforelse
            @if ($plan['due'])
                <span class="ms-auto">
                    {{ __('owner.plan_due', ['amount' => fmt_money($plan['due']->total, $plan['due']->currency), 'date' => fmt_date($plan['due']->due_date, tz: $business->timezone)]) }}
                </span>
            @endif
        </div>
    </div>
@endif

<main id="main" class="max-w-[68rem] mx-auto px-5 py-8 sm:py-10 rise">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="page-title min-w-0">{{ $title }}</h1>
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
        <div class="flash flash-error" role="alert">{{ __('admin.fix_errors') }}
            @if ($errors->hasAny(['status', 'bundle_id', 'version', 'file']))<span class="block mt-1">{{ $errors->first() }}</span>@endif
        </div>
    @endif

    {{ $slot }}
</main>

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
