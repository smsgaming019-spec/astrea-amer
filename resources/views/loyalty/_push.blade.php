{{-- Offers on this phone. Asked once, after the card is open; the phone's own question comes only after "Yes". --}}
<section class="offers-ask" data-push="{{ route('loyalty.push.on', $business->slug) }}" data-key="{{ config('astrea.push.public_key') }}" data-scope="{{ route('loyalty.show', $business->slug, false) }}" data-csrf="{{ csrf_token() }}" data-wait="{{ __('push.customer.wait') }}" data-failed="{{ __('push.customer.failed') }}" hidden>
    <div data-push-view="ask" hidden>
        <p class="offers-ask__q">{{ __('push.customer.ask', ['business' => $business->label]) }}</p>
        <p class="hint">{{ __('push.customer.ask_text') }}</p>
        <div class="offers-ask__b"><button type="button" class="cta" data-push-yes>{{ __('push.customer.yes') }}</button><button type="button" class="cta cta--quiet" data-push-no>{{ __('push.customer.no') }}</button></div>
    </div>
    <div data-push-view="iphone" hidden>
        <p class="offers-ask__q">{{ __('push.customer.iphone', ['business' => $business->label]) }}</p>
        <ol class="offers-ask__steps">@foreach (__('push.customer.iphone_steps') as $s)<li>{{ $s }}</li>@endforeach</ol>
        <button type="button" class="linkish" data-push-no>{{ __('push.customer.no') }}</button>
    </div>
    <p class="hint" data-push-view="on" hidden>{{ __('push.customer.on') }} <button type="button" class="linkish" data-push-stop>{{ __('push.customer.stop') }}</button></p>
    <p class="hint" data-push-view="off" hidden><button type="button" class="linkish" data-push-yes>{{ __('push.customer.turn_on') }}</button></p>
    <p class="hint" data-push-view="blocked" hidden>{{ __('push.customer.blocked') }}</p>
    <p class="err" data-push-error role="alert" hidden></p>
</section>
