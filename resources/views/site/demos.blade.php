@php $keys = $embed ? [$embed] : ['essential', 'loyalty', 'marketing', 'engagement']; @endphp
<x-layouts.site :title="__('web.demos.title')" page="demos" :embed="(bool) $embed">
    {{-- Interactive demos: a fictional business, played entirely in the browser. Nothing is read from or written to any real business. --}}
    @unless ($embed)
    <section class="page-hero t-ink sheet" data-theme="dark" aria-labelledby="dm-h" style="padding-bottom:0">
        <div class="wrap">
            <div class="head">
                <p class="eyebrow" data-enter>{{ __('web.demos.eyebrow') }}</p>
                <h1 class="display" id="dm-h" data-enter>{{ __('web.demos.headline') }}</h1>
                <p class="lede" data-enter>{{ __('web.demos.lede') }}</p>
            </div>
            <div class="demo-tabs">
                <div class="seg" role="tablist" aria-label="{{ __('web.demos.tabs') }}" data-tabs>
                    <span class="seg__thumb" aria-hidden="true"></span>
                    @foreach (['essential', 'loyalty', 'marketing', 'engagement'] as $i => $key)
                        <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="{{ $key }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" @if ($i) tabindex="-1" @endif>{{ __('web.demos.tab_'.$key) }}</button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    @endunless

    <section class="section t-ink" data-theme="dark" aria-label="{{ __('web.demos.live') }}" style="padding-top:{{ $embed ? '0.5rem' : '1.5rem' }}">
        <div class="wrap">
            @foreach ($keys as $i => $key)
                <div @unless($embed) role="tabpanel" aria-labelledby="tab-{{ $key }}" @endunless id="{{ $key }}" data-panel="{{ $key }}" data-demo="{{ $key }}" @if ($i) hidden @endif>
                    {{-- Self-playing tour: plays the demo below step by step, with a caption. --}}
                    <div class="tour t-ink" data-tour="{{ $key }}" hidden role="region" aria-label="{{ __('web.demos.watch') }}">
                        <div class="tour__row">
                            <span class="tour__step" data-tour-step></span>
                            <p class="tour__cap" data-tour-cap aria-live="polite"></p>
                            <div class="tour__ctrl">
                                <button class="btn btn--ghost btn--sm" type="button" data-tour-pause><span>{{ trans('webjs')['tour.pause'] }}</span></button>
                                <button class="btn btn--ghost btn--sm" type="button" data-tour-replay><span>{{ __('web.demos.replay') }}</span></button>
                                <button class="btn btn--ghost btn--sm" type="button" data-tour-stop><span>{{ __('web.demos.stop') }}</span></button>
                            </div>
                        </div>
                        <span class="tour__bar" aria-hidden="true"><i data-tour-progress></i></span>
                    </div>
                    <div class="demo">
                        <div class="demo__col demo__col--try">
                            <span class="tag">{{ __('web.demos.sample') }}</span>
                            <h2 class="h3">{{ __('web.demos.'.$key.'.title') }}</h2>
                            <p class="muted">{{ __('web.demos.'.$key.'.lede') }}</p>
                            <p><button class="btn btn--sm" type="button" data-tour-start="{{ $key }}" aria-expanded="false"><span>{{ __('web.demos.watch') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></p>
                            <div class="demo__try">
                                <h3 class="h4">{{ __('web.demos.try') }}</h3>
                                <ol class="mt-1">
                                    @foreach (__('web.demos.'.$key.'.steps') as $step)<li>{{ $step }}</li>@endforeach
                                </ol>
                            </div>
                            <p><button class="btn btn--ghost btn--sm" type="button" data-reset="{{ $key }}"><span>{{ __('web.demos.reset') }}</span></button></p>
                        </div>
                        <div class="demo__col" style="justify-items:center">
                            <div class="phone" role="region" aria-label="{{ __('web.demos.phone') }}" @if ($key === 'marketing') data-mk-phone @elseif ($key === 'essential') data-es-phone @endif>
                                <span class="phone__island" aria-hidden="true"></span>
                                <div class="phone__screen"><div class="phone__scroll" data-screen="{{ $key }}" aria-live="polite"></div></div>
                            </div>
                            <p class="fine">{{ __('web.demos.customer_sees') }}</p>
                        </div>
                        <div class="demo__col">
                            <div class="owner">
                                <div>
                                    <h3 class="h4">{{ __('web.demos.owner_sees') }}</h3>
                                    <p class="fine mt-1">{{ __('web.demos.'.$key.'.owner') }}</p>
                                </div>
                                @if ($key === 'essential')
                                    <div>
                                        <h4 class="fine">{{ __('web.demos.essential.sections') }}</h4>
                                        <ul class="mt-1" data-es-blocks></ul>
                                    </div>
                                    <form data-es-form class="mt-1">
                                        <label class="fine" for="es-price">{{ __('web.demos.essential.price') }}</label>
                                        <div style="display:flex;gap:.5rem;margin-top:.4rem"><input id="es-price" class="input" data-es-price type="number" min="0" max="999" step="0.01" inputmode="decimal" dir="ltr" style="min-width:0;flex:1;min-height:40px;padding:0 .8rem;border-radius:10px;background:var(--bg);color:var(--fg);border:1px solid var(--line)"><button class="btn btn--sm" type="submit"><span>{{ __('web.demos.essential.save') }}</span></button></div>
                                    </form>
                                    <div>
                                        <h4 class="fine">{{ __('web.demos.essential.colours') }}</h4>
                                        <div class="themes mt-1" data-es-colours></div>
                                    </div>
                                @elseif ($key === 'loyalty')
                                    <div class="owner__stats">
                                        <div><span>{{ __('web.demos.loyalty.day') }}</span><b data-o="day">1</b></div>
                                        <div><span>{{ __('web.demos.loyalty.visits') }}</span><b data-o="visits">0</b></div>
                                        <div><span>{{ __('web.demos.loyalty.codes') }}</span><b data-o="codes">0</b></div>
                                    </div>
                                    <button class="btn btn--sm" type="button" data-confirm-purchase disabled><span>{{ __('web.demos.loyalty.confirm_purchase') }} <b data-claim-code dir="ltr"></b></span></button>
                                    <button class="btn btn--sm btn--ghost" type="button" data-next-day><span>{{ __('web.demos.loyalty.next_day') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button>
                                    <div>
                                        <h4 class="fine">{{ __('web.demos.loyalty.prize_codes') }}</h4>
                                        <ul class="codes mt-1" data-codes><li class="muted">{{ __('web.demos.loyalty.no_codes') }}</li></ul>
                                    </div>
                                @elseif ($key === 'marketing')
                                    <div>
                                        <h4 class="fine">{{ __('web.demos.marketing.theme') }}</h4>
                                        <div class="themes mt-1" data-themes></div>
                                    </div>
                                    <div class="plan" style="background:var(--bg);padding:1rem 1.1rem">
                                        <div class="plan__head"><span><span>{{ __('web.demos.marketing.event') }}</span>: {{ trans('webjs')['k.event'] }}</span><button class="switch" type="button" role="switch" aria-checked="false" data-mk="event" aria-label="{{ trans('webjs')['k.event'] }}"></button></div>
                                    </div>
                                    <div class="plan" style="background:var(--bg);padding:1rem 1.1rem;margin-top:0">
                                        <div class="plan__head"><span><span>{{ __('web.demos.marketing.campaign') }}</span>: <span>{{ trans('webjs')['k.offer.c'] }}</span></span><button class="switch" type="button" role="switch" aria-checked="false" data-mk="campaign" aria-label="{{ trans('webjs')['k.offer.c'] }}"></button></div>
                                    </div>
                                    <p class="fine" data-mk-state></p>
                                @else
                                    <div class="owner__stats" style="grid-template-columns:repeat(3,1fr)">
                                        <div><span>{{ __('web.demos.engagement.answers') }}</span><b data-e="answers">0</b></div>
                                        <div><span>{{ __('web.demos.engagement.average') }}</span><b data-e="avg">–</b></div>
                                        <div><span>{{ __('web.demos.engagement.entries') }}</span><b data-e="entries">3</b></div>
                                    </div>
                                    <button class="btn btn--sm" type="button" data-pick><span>{{ __('web.demos.engagement.pick') }}</span></button>
                                    <div data-winner hidden class="toast"></div>
                                @endif
                                <div>
                                    <h4 class="fine">{{ __('web.demos.loyalty.activity') }}</h4>
                                    <ol class="log mt-1" data-log="{{ $key }}" aria-live="polite"></ol>
                                </div>
                            </div>
                            <details class="disc">
                                <summary><span>{{ __('web.demos.honest') }}</span><span class="disc__icon" aria-hidden="true"></span></summary>
                                <ul class="ticks disc__body">
                                    @foreach (__('web.demos.'.$key.'.honest') as $item)<li>{{ $item }}</li>@endforeach
                                </ul>
                            </details>
                        </div>
                    </div>
                </div>
            @endforeach
            <p class="fine mt-3 maxw-30">{{ __('web.demos.isolation') }}</p>
        </div>
    </section>
</x-layouts.site>
