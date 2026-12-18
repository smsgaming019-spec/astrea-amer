{{-- Closing call, shared by several pages. $second: optional [route, label key]; $arc: draw the gold arc. --}}
<section class="cta section {{ $tone ?? 't-light' }} sheet" data-theme="light" aria-labelledby="cta-title">
    <div class="wrap">
        @if (! empty($arc))
            <div class="cta__arc" data-lottie="/assets/lottie/arc.json" data-lottie-once aria-hidden="true">
                <svg viewBox="0 0 600 200"><path d="M30 172H570" stroke="#a39d97" stroke-width="1.25" fill="none"/><path d="M70 168C250 150 420 70 560 42" stroke="#c39956" stroke-width="2.5" stroke-linecap="round" fill="none"/></svg>
            </div>
        @endif
        <h2 class="h2" id="cta-title">{{ __('web.cta.title') }}</h2>
        <p class="lede mt-1">{{ __('web.cta.lede') }}</p>
        <div class="btn-row">
            <a class="btn" href="{{ site_url('site.contact') }}" data-magnetic><span>{{ __('web.talk') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
            @isset($second)
                <a class="btn btn--ghost" href="{{ site_url($second[0]) }}">{{ __($second[1]) }}</a>
            @endisset
        </div>
    </div>
</section>
