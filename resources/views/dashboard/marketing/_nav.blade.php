{{-- Bundle Two sections; each shown only when its feature is unlocked and the user has the permission. --}}
@php
    $u = auth()->user();
    $ent = app(\App\Services\EntitlementService::class);
    $b = $u->business()->first();
    $items = array_filter([
        ['dashboard.marketing.offers', 'offers', $ent->isEnabled($b, 'offers') && $u->hasBusinessPermission('offers.manage')],
        ['dashboard.marketing.events', 'events', $ent->isEnabled($b, 'events') && $u->hasBusinessPermission('offers.manage')],
        ['dashboard.marketing.campaigns', 'campaigns', $ent->isEnabled($b, 'campaigns') && $u->hasBusinessPermission('campaigns.manage')],
        ['dashboard.marketing.polls', 'polls', $ent->isEnabled($b, 'polls') && $u->hasBusinessPermission('offers.manage')],
    ], fn ($i) => $i[2]);
@endphp
<nav class="pill-tabs mb-8" aria-label="{{ __('marketing.nav_label') }}">
    <ul role="list">
        @foreach ($items as [$route, $key])
            @php $on = request()->routeIs($route.'*'); @endphp
            <li><a href="{{ route($route) }}" @class(['is-on' => $on]) @if($on) aria-current="page" @endif>{{ __('marketing.nav.'.$key) }}</a></li>
        @endforeach
        @if ($ent->isEnabled($b, 'themes') && $u->hasBusinessPermission('page.edit'))
            <li><a href="{{ route('dashboard.page.edit') }}#theme">{{ __('marketing.nav.themes') }}</a></li>
        @endif
    </ul>
</nav>
