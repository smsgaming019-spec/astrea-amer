<x-layouts.owner :title="__('loyalty.owner.nav.redeem')" :purpose="__('loyalty.owner.redeem_purpose')">
    @include('dashboard.loyalty._nav')
    @if ($r = session('redeem_result'))
        <div @class(['flash', 'flash-success' => $r['status'] === 'redeemed', 'flash-error' => $r['status'] !== 'redeemed']) role="status">
            {{ __('loyalty.owner.redeem_status.'.$r['status'], ['prize' => $r['prize'], 'name' => $r['customer'], 'code' => $r['code']]) }}
        </div>
    @endif
    <form method="POST" action="{{ route('dashboard.loyalty.redeem.store') }}" class="flex flex-wrap gap-3 items-end max-w-lg">
        @csrf
        <x-admin.field name="code" :label="__('loyalty.owner.code')" required autocomplete="off" autocapitalize="characters" dir="ltr" class="uppercase tracking-[0.2em] text-[18px]" />
        <button type="submit" class="btn">{{ __('loyalty.owner.redeem') }}</button>
    </form>

    <h2 class="section-label border-b border-ink pb-2 mt-10">{{ __('loyalty.owner.recent_redemptions') }}</h2>
    @if ($recent->isEmpty())
        <x-admin.empty :title="__('loyalty.owner.no_redemptions')" />
    @else
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('loyalty.owner.code') }}</th><th>{{ __('loyalty.owner.prize') }}</th><th>{{ __('loyalty.owner.name') }}</th><th>{{ __('loyalty.owner.when') }}</th><th>{{ __('loyalty.owner.by') }}</th></tr></thead>
            <tbody>@foreach ($recent as $c)
                <tr><td dir="ltr" class="num">{{ $c->code }}</td><td>{{ $c->reward?->prize?->label }}</td><td>{{ $c->reward?->customer?->name }}</td><td>{{ fmt_date($c->redeemed_at, true, $business->timezone) }}</td><td>{{ $c->redeemer?->name ?? '—' }}</td></tr>
            @endforeach</tbody>
        </table></div>
    @endif
</x-layouts.owner>
