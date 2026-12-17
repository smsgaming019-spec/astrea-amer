{{-- Simulated customer screens of the loyalty card. Driven by demo.js; nothing is sent anywhere. --}}
@include('site.demo._head')
<div class="ps-screen" data-screen="card">
    <h3 class="ps-h">{{ __('demo.loyalty.hello', ['name' => $demo['customer']]) }}</h3>
    <ol class="stamps" data-stamps aria-label="{{ __('demo.loyalty.stamps_label') }}">
        @for ($i = 1; $i <= $demo['stamps']; $i++)<li><span>{{ $i }}</span></li>@endfor
    </ol>
    <p class="ps-meta" data-count></p>
    <p class="ps-note" data-card-note>{{ __('demo.loyalty.card_note') }}</p>
    <button type="button" class="ps-cta ps-tap" data-act="tap"><span class="ps-waves" aria-hidden="true"><i></i><i></i><i></i></span>{{ __('demo.loyalty.tap') }}</button>
</div>
<div class="ps-screen" data-screen="pin" hidden>
    <h3 class="ps-h">{{ __('demo.loyalty.pin_title') }}</h3>
    <p class="ps-meta">{{ __('demo.loyalty.pin_hint') }}</p>
    <div class="pin-dots" data-pin-dots aria-hidden="true"><i></i><i></i><i></i><i></i></div>
    <div class="pad" dir="ltr">
        @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $d)<button type="button" data-digit="{{ $d }}">{{ $d }}</button>@endforeach
        <span></span><button type="button" data-digit="0">0</button><button type="button" data-back aria-label="{{ __('demo.loyalty.delete') }}">⌫</button>
    </div>
    <p class="ps-fine">{{ __('demo.loyalty.timer') }} <b data-timer dir="ltr">45</b></p>
</div>
<div class="ps-screen" data-screen="reward" hidden>
    <p class="ps-eyebrow">{{ __('demo.loyalty.reward_eyebrow') }}</p>
    <h3 class="ps-h">{{ __('demo.loyalty.reward_title') }}</h3>
    <p class="ps-meta">{{ __('demo.loyalty.reward_text') }}</p>
    <div class="ps-choice">
        <button type="button" class="ps-cta" data-act="wheel">{{ __('demo.loyalty.wheel') }}</button>
        <button type="button" class="ps-cta ps-cta--ghost" data-act="scratch">{{ __('demo.loyalty.scratch') }}</button>
    </div>
</div>
<div class="ps-screen" data-screen="wheel" hidden>
    <h3 class="ps-h">{{ __('demo.loyalty.wheel') }}</h3>
    <div class="ps-wheel"><svg viewBox="-110 -110 220 220" data-wheel-disc></svg><span class="ps-wheel__pin" aria-hidden="true"></span></div>
</div>
<div class="ps-screen" data-screen="scratch" hidden>
    <h3 class="ps-h">{{ __('demo.loyalty.scratch') }}</h3>
    <p class="ps-meta">{{ __('demo.loyalty.scratch_hint') }}</p>
    <div class="ps-scratch"><p data-scratch-prize></p><canvas data-scratch-cover></canvas></div>
</div>
<div class="ps-screen" data-screen="result" hidden>
    <p class="ps-eyebrow">{{ __('demo.loyalty.result_eyebrow') }}</p>
    <h3 class="ps-h ps-prize" data-prize></h3>
    <p class="ps-code" data-code dir="ltr"></p>
    <p class="ps-meta" data-code-hint>{{ __('demo.loyalty.code_hint') }}</p>
    <button type="button" class="ps-cta" data-act="restart">{{ __('demo.loyalty.new_card') }}</button>
</div>
