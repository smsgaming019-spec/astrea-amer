{{-- Loyalty sub-sections; each shown only with its permission. --}}
@php
    $u = auth()->user();
    $items = array_filter([
        ['dashboard.loyalty.index', 'overview', true],
        ['dashboard.loyalty.customers', 'customers', $u->hasBusinessPermission('customers.view')],
        ['dashboard.loyalty.redeem', 'redeem', $u->hasBusinessPermission('redemptions.redeem')],
        ['dashboard.loyalty.prizes', 'prizes', $u->hasBusinessPermission('prizes.manage')],
        ['dashboard.loyalty.review', 'review', $u->hasBusinessPermission('fraud.review')],
        ['dashboard.loyalty.push.index', 'push', $u->isOwner()],
        ['dashboard.loyalty.settings', 'settings', $u->isOwner()],
    ], fn ($i) => $i[2]);
@endphp
<nav class="mb-8 border-b border-rule overflow-x-auto overflow-y-hidden" aria-label="{{ __('loyalty.owner.nav_label') }}">
    <ul class="flex gap-6 text-[13px] whitespace-nowrap">
        @foreach ($items as [$route, $key])
            @php $on = request()->routeIs(str_replace('.push.index', '.push', $route).'*') && ($route !== 'dashboard.loyalty.index' || request()->routeIs('dashboard.loyalty.index')); @endphp
            <li><a href="{{ route($route) }}" @class(['block py-2.5 no-underline border-b-2 -mb-px', 'border-ink font-semibold' => $on, 'border-transparent text-mute hover:text-ink' => ! $on]) @if($on) aria-current="page" @endif>{{ __('loyalty.owner.nav.'.$key) }}</a></li>
        @endforeach
    </ul>
</nav>
