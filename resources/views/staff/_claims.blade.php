{{-- Purchases waiting for this counter, oldest first. --}}
@php $max = \App\Models\LoyaltyCustomer::VISITS_PER_REWARD; @endphp
@forelse ($claims as $c)
    @php [, $n] = $c->customer->progress(); $n = $n >= $max ? 0 : $n; @endphp
    <article class="staff-claim" data-claim="{{ $c->id }}">
        <p class="staff-claim__code" dir="ltr" aria-label="{{ __('loyalty.public.claim_code') }}">{{ $c->code }}</p>
        <div class="min-w-0">
            <h2>{{ $c->customer->name }}</h2>
            <p class="text-mute">{{ __('loyalty.owner.points_of', ['n' => $n, 'max' => $max]) }}, <time>{{ $c->requested_at->copy()->setTimezone($business->timezone)->format('H:i') }}</time></p>
        </div>
        @if ($n === $max - 1)<p class="staff-claim__note">{{ __('loyalty.staff.seventh') }}</p>@endif
        @if ($c->signals)<p class="staff-claim__note text-mute">{{ collect($c->signals)->map(fn ($s) => __('loyalty.owner.flag_type.'.$s))->join(', ') }}</p>@endif
        <form method="POST" action="{{ route('dashboard.loyalty.claims.confirm', $c) }}">@csrf<input type="hidden" name="screen" value="staff"><button type="submit" class="btn staff-yes">{{ __('loyalty.owner.confirm_purchase') }}</button></form>
        <form method="POST" action="{{ route('dashboard.loyalty.claims.reject', $c) }}" data-confirm="{{ __('loyalty.owner.reject_confirm') }}">@csrf<input type="hidden" name="screen" value="staff"><button type="submit" class="btn btn-quiet">{{ __('loyalty.owner.reject') }}</button></form>
    </article>
@empty
    <div class="staff-empty">
        <p class="staff-empty__title">{{ __('loyalty.owner.cashier_none') }}</p>
        <p class="text-mute">{{ __('loyalty.staff.none_text') }}</p>
    </div>
@endforelse
