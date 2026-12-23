<x-loyalty-layout :business="$business" :colors="$colors" :logo="$logo" :title="__('loyalty.public.title')">
    @php $status = session('loyalty_status'); $max = \App\Models\LoyaltyCustomer::VISITS_PER_REWARD; @endphp

    @if ($state === 'signin')
        {{-- Opened from the website or the QR code: look at the card. Never gives a point. --}}
        <h1>{{ __('loyalty.public.my_card') }}</h1>
        @if ($status === 'expired')<p class="note" role="status">{{ __('loyalty.public.expired') }}</p>@endif
        <p class="intro">{{ __('loyalty.public.signin_text') }}</p>
        <form method="POST" action="{{ route('loyalty.sign-in', $business->slug) }}" class="form" data-busy-label="{{ __('loyalty.public.wait') }}">
            @csrf
            @if ($rememberedPhone)
                <p class="who">{{ __('loyalty.public.phone_on_device', ['phone' => '•••'.substr($rememberedPhone, -3)]) }}</p>
            @else
                <label class="lbl" for="phone">{{ __('loyalty.public.phone') }}</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" class="field" value="{{ old('phone') }}" required dir="ltr">
            @endif
            @error('phone')<p class="err" role="alert">{{ $message }}</p>@enderror
            @include('loyalty._pin', ['name' => 'pin', 'label' => __('loyalty.public.pin')])
            <label class="consent"><input type="checkbox" name="keep" value="1" checked> <span>{{ __('loyalty.public.keep') }}</span></label>
            <button type="submit" class="cta">{{ __('loyalty.public.open_card') }}</button>
        </form>
        <div class="alt">
            <a href="{{ route('loyalty.show', [$business->slug, 'register' => 1]) }}">{{ __('loyalty.public.new_here') }}</a>
            @if ($rememberedPhone)
                <form method="POST" action="{{ route('loyalty.forget', $business->slug) }}">@csrf<button type="submit" class="linkish">{{ __('loyalty.public.not_me') }}</button></form>
            @endif
        </div>
        <p class="fine">{{ __('loyalty.public.tap_text') }}</p>

    @elseif ($state === 'pin')
        <h1>{{ __('loyalty.public.pin_title') }}</h1>
        <p class="intro">{{ __('loyalty.public.pin_text') }}</p>
        <p class="timer" data-expires="{{ $expiresIn }}" aria-live="polite">{{ __('loyalty.public.time_left') }} <b data-seconds>{{ $expiresIn }}</b>s</p>
        <form method="POST" action="{{ route('loyalty.check-in', $business->slug) }}" class="form" data-geo="{{ $settings->location_check ? '1' : '0' }}" data-busy-label="{{ __('loyalty.public.wait') }}">
            @csrf
            @if ($rememberedPhone)
                <p class="who">{{ __('loyalty.public.phone_on_device', ['phone' => '•••'.substr($rememberedPhone, -3)]) }}</p>
            @else
                <label class="lbl" for="phone">{{ __('loyalty.public.phone') }}</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" class="field" value="{{ old('phone') }}" required dir="ltr">
                @error('phone')<p class="err" role="alert">{{ $message }}</p>@enderror
            @endif
            @include('loyalty._pin', ['name' => 'pin', 'label' => __('loyalty.public.pin')])
            <input type="hidden" name="lat"><input type="hidden" name="lng"><input type="hidden" name="accuracy">
            @if ($settings->location_check)<p class="hint">{{ __('loyalty.public.location_hint') }}</p>@endif
            <button type="submit" class="cta">{{ __('loyalty.public.collect') }}</button>
        </form>
        <div class="alt">
            <a href="{{ route('loyalty.show', [$business->slug, 'register' => 1]) }}">{{ __('loyalty.public.new_here') }}</a>
            @if ($rememberedPhone)
                <form method="POST" action="{{ route('loyalty.forget', $business->slug) }}">@csrf<button type="submit" class="linkish">{{ __('loyalty.public.not_me') }}</button></form>
            @endif
        </div>

    @elseif ($state === 'register')
        <h1>{{ __('loyalty.public.register_title') }}</h1>
        <p class="intro">{{ __('loyalty.public.register_text') }}</p>
        <form method="POST" action="{{ route('loyalty.register', $business->slug) }}" class="form" data-busy-label="{{ __('loyalty.public.wait') }}">
            @csrf
            <label class="lbl" for="name">{{ __('loyalty.public.name') }}</label>
            <input id="name" name="name" class="field" value="{{ old('name') }}" required maxlength="80" autocomplete="name">
            @error('name')<p class="err" role="alert">{{ $message }}</p>@enderror
            <label class="lbl" for="phone">{{ __('loyalty.public.phone') }}</label>
            <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" class="field" value="{{ old('phone') }}" required dir="ltr">
            @error('phone')<p class="err" role="alert">{{ $message }}</p>@enderror
            @include('loyalty._pin', ['name' => 'pin', 'label' => __('loyalty.public.choose_pin')])
            @include('loyalty._pin', ['name' => 'pin_confirmation', 'label' => __('loyalty.public.repeat_pin')])
            <p class="hint">{{ __($signedTap ? 'loyalty.public.pin_hint_once' : 'loyalty.public.pin_hint') }}</p>
            <p class="hint">{{ __('loyalty.public.data_hint', ['business' => $business->label]) }}</p>
            @unless ($hasTap)<label class="consent"><input type="checkbox" name="keep" value="1" checked> <span>{{ __('loyalty.public.keep') }}</span></label>@endunless
            <button type="submit" class="cta">{{ __('loyalty.public.register') }}</button>
        </form>
        <div class="alt"><a href="{{ route('loyalty.show', $business->slug) }}">{{ __('loyalty.public.have_account') }}</a></div>

    @elseif ($state === 'change_pin')
        <h1>{{ __('loyalty.public.new_pin_title') }}</h1>
        <p class="intro">{{ __('loyalty.public.new_pin_text') }}</p>
        <form method="POST" action="{{ route('loyalty.pin', $business->slug) }}" class="form" data-busy-label="{{ __('loyalty.public.wait') }}">
            @csrf
            @include('loyalty._pin', ['name' => 'pin', 'label' => __('loyalty.public.choose_pin')])
            @include('loyalty._pin', ['name' => 'pin_confirmation', 'label' => __('loyalty.public.repeat_pin')])
            <button type="submit" class="cta">{{ __('loyalty.public.save_pin') }}</button>
        </form>

    @elseif ($state === 'waiting')
        {{-- A purchase waiting for the cashier. The page checks by itself and moves on when it is decided. --}}
        <h1>{{ __('loyalty.public.waiting_title') }}</h1>
        <p class="intro">{{ __('loyalty.public.waiting_text') }}</p>
        <p class="claim-code" dir="ltr" aria-label="{{ __('loyalty.public.claim_code') }}">{{ $claim->code }}</p>
        <p class="hint" data-claim-poll="{{ route('loyalty.claim', $business->slug) }}" data-reload="{{ route('loyalty.show', $business->slug) }}" aria-live="polite">{{ __('loyalty.public.waiting_hint', ['name' => $customer->name, 'minutes' => \App\Services\Loyalty\LoyaltyService::CLAIM_MINUTES]) }}</p>
        <a class="cta cta--quiet" href="{{ route('loyalty.show', $business->slug) }}">{{ __('loyalty.public.check_again') }}</a>

    @else
        {{-- progress --}}
        @php $visits = $summary['visits']; $reward = $summary['reward']; @endphp
        <h1>{{ __('loyalty.public.hello', ['name' => $customer->name]) }}</h1>
        @if ($status)
            <p @class(['result', 'result--ok' => in_array($status, ['collected', 'pending', 'registered'], true)]) role="status">{{ __('loyalty.public.status.'.$status) }}</p>
        @endif
        @php $when = $history->where('cycle_no', $summary['cycle'])->keyBy('visit_no'); @endphp
        {{-- The card itself, in the business's own design. Pressing a collected stamp shows the day it was given. --}}
        <section class="lcard" aria-label="{{ __('loyalty.public.my_card') }}">
            @if ($design['mode'] === 'custom')
                <iframe class="lc-frame" title="{{ __('loyalty.public.my_card') }}" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" data-src="{{ \App\Services\Loyalty\CardDesignService::url($business, $design['custom']) }}" data-card="{{ json_encode($cardData + ['fresh' => $status === 'collected']) }}"></iframe>
            @else
                @php
                    $days = [];
                    for ($i = 1; $i <= $max; $i++) {
                        $days[$i] = $i <= $visits && isset($when[$i]) ? __('loyalty.public.history_point', ['n' => $i]).': '.fmt_date($when[$i]->visited_at, false, $business->timezone) : __($i === $max ? 'loyalty.public.stamp_gift' : 'loyalty.public.stamp_empty', ['n' => $i]);
                    }
                @endphp
                <x-loyalty-card :design="$design" :business="$business" :n="$visits" :logo="\App\Support\CardDesign::logo($design, $logo)" :days="$days" :new="$status === 'collected'" />
            @endif
            <p class="count">{{ __('loyalty.public.progress', ['n' => $visits, 'max' => $max]) }}</p>
            <p class="stamp-info" data-stamp-info aria-live="polite">{{ $reward ? __('loyalty.public.reward_ready') : __('loyalty.public.next', ['n' => $max - $visits]) }}</p>
        </section>
        @if ($reward)
            <div class="gift" data-celebrate>
                <p class="gift-title">{{ __('loyalty.public.reward_ready') }}</p>
                <a class="cta" href="{{ route('loyalty.reward', $business->slug) }}">{{ $reward->status === 'awaiting_choice' ? __('loyalty.public.play') : __('loyalty.public.show_code') }}</a>
            </div>
        @else
            <p class="hint">{{ __('loyalty.public.how_point') }}</p>
        @endif
        @if ($push)@include('loyalty._push')@endif
        @if ($prizes->isNotEmpty())
            <section class="history" aria-labelledby="prizes-title">
                <h2 id="prizes-title" class="lbl">{{ __('loyalty.public.prizes') }}</h2>
                <ul>
                    @foreach ($prizes as $p)
                        <li><span>{{ $p->prize?->label ?? __('loyalty.public.prize_game') }}</span><span>
                            @if ($p->status === 'awaiting_choice'){{ __('loyalty.public.prize_waiting') }}
                            @elseif ($p->code?->status === 'issued'){{ __('loyalty.public.prize_ready') }}
                            @elseif ($p->code?->status === 'redeemed'){{ __('loyalty.public.prize_collected', ['date' => fmt_date($p->code->redeemed_at, false, $business->timezone)]) }}
                            @else{{ fmt_date($p->decided_at ?? $p->earned_at, false, $business->timezone) }}@endif
                        </span></li>
                    @endforeach
                </ul>
            </section>
        @endif
        @if ($canWin->isNotEmpty())
            <section class="history" aria-labelledby="win-title">
                <h2 id="win-title" class="lbl">{{ __('loyalty.public.can_win') }}</h2>
                <ul>@foreach ($canWin as $p)<li><span>{{ $p->label }}</span></li>@endforeach</ul>
            </section>
        @endif
        @if ($history->isNotEmpty())
            <section class="history" aria-labelledby="history-title">
                <h2 id="history-title" class="lbl">{{ __('loyalty.public.history') }}</h2>
                <ul>
                    @foreach ($history as $h)
                        <li><span>{{ __('loyalty.public.history_point', ['n' => $h->visit_no]) }}</span><span>{{ fmt_date($h->visited_at, false, $business->timezone) }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endif
        <form method="POST" action="{{ route('loyalty.forget', $business->slug) }}" class="alt">@csrf<button type="submit" class="linkish">{{ __('loyalty.public.sign_out') }}</button><a href="{{ route('page.show', $business->slug) }}">{{ __('loyalty.public.to_site') }}</a></form>
    @endif
</x-loyalty-layout>
