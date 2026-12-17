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
<nav class="mb-8 border-b border-rule overflow-x-auto overflow-y-hidden" aria-label="{{ __('engagement.owner.nav_label') }}">
    <ul class="flex gap-6 text-[13px] whitespace-nowrap">
        @foreach ($items as [$route, $key])
            @php $on = request()->routeIs($route.'*'); @endphp
            <li><a href="{{ route($route) }}" @class(['block py-2.5 no-underline border-b-2 -mb-px', 'border-ink font-semibold' => $on, 'border-transparent text-mute hover:text-ink' => ! $on]) @if($on) aria-current="page" @endif>{{ __('engagement.owner.nav.'.$key) }}</a></li>
        @endforeach
    </ul>
</nav>
