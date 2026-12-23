{{-- Cashier: confirm purchases (the only way a point is given), check a customer's points, hand over prizes once. --}}
@php $max = \App\Models\LoyaltyCustomer::VISITS_PER_REWARD; @endphp
<x-layouts.owner :title="__('loyalty.owner.nav.redeem')" :purpose="__('loyalty.owner.cashier_purpose')">
    @include('dashboard.loyalty._nav')
    <p class="mb-8 text-[14px]"><a href="{{ route('staff.home') }}" class="font-medium">{{ __('loyalty.staff.open') }}</a> <span class="text-mute">{{ __('loyalty.staff.open_hint') }}</span></p>

    <section aria-labelledby="waiting-h">
        <h2 id="waiting-h" class="section-label border-b border-ink pb-2">{{ __('loyalty.owner.cashier_waiting') }}</h2>
        <p class="hint mb-4">{{ __('loyalty.owner.cashier_waiting_hint') }}</p>
        <div data-claims-live="{{ route('dashboard.loyalty.claims') }}" aria-live="polite">
            @include('dashboard.loyalty._claims')
        </div>
    </section>

    <div class="grid lg:grid-cols-2 gap-10 mt-12">
        <section aria-labelledby="check-h">
            <h2 id="check-h" class="section-label border-b border-ink pb-2">{{ __('loyalty.owner.check_title') }}</h2>
            <form method="GET" action="{{ route('dashboard.loyalty.redeem') }}" class="flex flex-wrap gap-3 items-end">
                <x-admin.field name="phone" type="tel" :label="__('loyalty.owner.phone')" :value="request('phone')" :hint="__('loyalty.owner.check_hint')" dir="ltr" autocomplete="off" />
                <button type="submit" class="btn btn-quiet mb-5">{{ __('loyalty.owner.check') }}</button>
            </form>
            @if ($check === 'unknown')
                <p class="text-[14px] text-mute" role="status">{{ __('loyalty.owner.check_unknown') }}</p>
            @elseif ($check)
                @php $n = $check['summary']['visits']; $reward = $check['summary']['reward']; @endphp
                <div class="py-3" role="status">
                    <p class="font-semibold">{{ $check['customer']->name }} <span class="text-mute font-normal" dir="ltr">•••{{ substr($check['customer']->phone, -3) }}</span></p>
                    <div class="stamp-row" aria-label="{{ __('loyalty.owner.points_of', ['n' => $n, 'max' => $max]) }}">
                        @for ($i = 1; $i <= $max; $i++)<span @class(['is-on' => $i <= $n])></span>@endfor
                    </div>
                    <p class="text-[14px] mt-2">{{ __('loyalty.owner.points_of', ['n' => $n, 'max' => $max]) }}@if ($reward) · <strong>{{ $reward->status === 'awaiting_choice' ? __('loyalty.owner.check_reward_awaiting') : __('loyalty.owner.check_reward_code') }}</strong>@endif</p>
                    @if ($check['customer']->status !== 'active')<p class="error mt-2">{{ __('loyalty.owner.claim_status.blocked') }}</p>@endif
                    @if ($check['history']->isNotEmpty())
                        <h3 class="text-[12px] text-mute mt-4">{{ __('loyalty.owner.last_points') }}</h3>
                        <ul class="text-[13px] mt-1">
                            @foreach ($check['history'] as $h)
                                <li class="flex justify-between gap-4 py-1.5 border-b border-rule"><span>{{ __('loyalty.public.history_point', ['n' => $h->visit_no]) }} · {{ fmt_date($h->visited_at, true, $business->timezone) }}</span><span class="text-mute">{{ $h->confirmer ? __('loyalty.owner.confirmed_by', ['name' => $h->confirmer->name]) : __($h->tapToken?->signed_tap ? 'loyalty.owner.by_ntag424' : 'loyalty.owner.before_cashier') }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </section>

        <section aria-labelledby="handover-h">
            <h2 id="handover-h" class="section-label border-b border-ink pb-2">{{ __('loyalty.owner.handover_title') }}</h2>
            @if ($r = session('redeem_result'))
                <div @class(['flash', 'flash-success' => $r['status'] === 'redeemed', 'flash-error' => $r['status'] !== 'redeemed']) role="status">
                    {{ __('loyalty.owner.redeem_status.'.$r['status'], ['prize' => $r['prize'], 'name' => $r['customer'], 'code' => $r['code']]) }}
                </div>
            @endif
            <p class="hint">{{ __('loyalty.owner.redeem_purpose') }}</p>
            <form method="POST" action="{{ route('dashboard.loyalty.redeem.store') }}" class="flex flex-wrap gap-3 items-end">
                @csrf
                <x-admin.field name="code" :label="__('loyalty.owner.code')" required autocomplete="off" autocapitalize="characters" dir="ltr" class="uppercase tracking-[0.2em] text-[18px]" />
                <button type="submit" class="btn mb-5">{{ __('loyalty.owner.redeem') }}</button>
            </form>
        </section>
    </div>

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
