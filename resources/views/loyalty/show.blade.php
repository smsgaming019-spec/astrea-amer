<x-loyalty-layout :business="$business" :colors="$colors" :logo="$logo" :title="__('loyalty.public.title')">
    @php $status = session('loyalty_status'); $max = \App\Models\LoyaltyCustomer::VISITS_PER_REWARD; @endphp

    @if ($state === 'tap')
        <h1>{{ __('loyalty.public.tap_title') }}</h1>
        <p class="intro">{{ __('loyalty.public.tap_text') }}</p>
        @if ($status === 'expired')<p class="note" role="status">{{ __('loyalty.public.expired') }}</p>@endif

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
            <p class="hint">{{ __('loyalty.public.pin_hint') }}</p>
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
            <p @class(['result', 'result--ok' => in_array($status, ['collected', 'pending'], true)]) role="status">{{ __('loyalty.public.status.'.$status) }}</p>
        @endif
        <div class="stamps" role="img" aria-label="{{ __('loyalty.public.progress', ['n' => $visits, 'max' => $max]) }}">
            @for ($i = 1; $i <= $max; $i++)
                <span @class(['stamp', 'is-on' => $i <= $visits, 'is-new' => $status === 'collected' && $i === $visits, 'is-gift' => $i === $max])>{{ $i === $max ? '★' : $i }}</span>
            @endfor
        </div>
        <p class="count">{{ __('loyalty.public.progress', ['n' => $visits, 'max' => $max]) }}</p>
        @if ($reward)
            <div class="gift" data-celebrate>
                <p class="gift-title">{{ __('loyalty.public.reward_ready') }}</p>
                <a class="cta" href="{{ route('loyalty.reward', $business->slug) }}">{{ $reward->status === 'awaiting_choice' ? __('loyalty.public.play') : __('loyalty.public.show_code') }}</a>
            </div>
        @else
            <p class="intro">{{ __('loyalty.public.next', ['n' => $max - $visits]) }}</p>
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
        <form method="POST" action="{{ route('loyalty.forget', $business->slug) }}" class="alt">@csrf<button type="submit" class="linkish">{{ __('loyalty.public.done') }}</button></form>
    @endif
</x-loyalty-layout>
