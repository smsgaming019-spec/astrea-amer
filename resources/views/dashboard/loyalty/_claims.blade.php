{{-- Purchases waiting for the cashier. Refreshed every few seconds by the cashier screen. --}}
@php $max = \App\Models\LoyaltyCustomer::VISITS_PER_REWARD; @endphp
@if ($claims->isEmpty())
    <x-admin.empty :title="__('loyalty.owner.cashier_none')" :text="__('loyalty.owner.cashier_none_text')" />
@else
    <ul class="claims">
        @foreach ($claims as $c)
            @php [, $n] = $c->customer->progress(); $n = $n >= $max ? 0 : $n; @endphp
            <li class="claim" id="claim-{{ $c->id }}">
                <span class="claim-code-sm" dir="ltr">{{ $c->code }}</span>
                <span class="min-w-0">
                    <strong class="block">{{ $c->customer->name }}</strong>
                    <span class="block text-[13px] text-mute"><span dir="ltr">•••{{ substr($c->customer->phone, -3) }}</span> · {{ __('loyalty.owner.points_of', ['n' => $n, 'max' => $max]) }} · {{ __('loyalty.owner.asked_at', ['when' => fmt_date($c->requested_at, true, $business->timezone)]) }}</span>
                    @if ($c->signals)<span class="block text-[12px] text-mute">{{ collect($c->signals)->map(fn ($s) => __('loyalty.owner.flag_type.'.$s))->join(' · ') }}</span>@endif
                </span>
                <span class="flex flex-wrap gap-2 justify-end">
                    <form method="POST" action="{{ route('dashboard.loyalty.claims.confirm', $c) }}">@csrf<button type="submit" class="btn">{{ __('loyalty.owner.confirm_purchase') }}</button></form>
                    <form method="POST" action="{{ route('dashboard.loyalty.claims.reject', $c) }}" data-confirm="{{ __('loyalty.owner.reject_confirm') }}">@csrf<button type="submit" class="btn btn-quiet">{{ __('loyalty.owner.reject') }}</button></form>
                </span>
            </li>
        @endforeach
    </ul>
@endif
