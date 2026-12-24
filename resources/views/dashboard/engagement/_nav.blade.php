{{-- Bundle Three sections; each shown only when its feature is unlocked and the user has the permission. --}}
@php
    $u = auth()->user();
    $ent = app(\App\Services\EntitlementService::class);
    $b = $u->business()->first();
    $items = array_filter([
        ['dashboard.engagement.reviews', 'reviews', $ent->isEnabled($b, 'google_review') && $u->hasBusinessPermission('page.edit')],
        ['dashboard.engagement.survey', 'survey', $ent->isEnabled($b, 'survey') && $u->hasBusinessPermission('survey.view')],
        ['dashboard.engagement.draw', 'draw', $ent->isEnabled($b, 'monthly_draw') && $u->hasBusinessPermission('draw.manage')],
    ], fn ($i) => $i[2]);
@endphp
<nav class="pill-tabs mb-8" aria-label="{{ __('engagement.owner.nav_label') }}">
    <ul role="list">
        @foreach ($items as [$route, $key])
            @php $on = request()->routeIs($route.'*'); @endphp
            <li><a href="{{ route($route) }}" @class(['is-on' => $on]) @if($on) aria-current="page" @endif>{{ __('engagement.owner.nav.'.$key) }}</a></li>
        @endforeach
    </ul>
</nav>
