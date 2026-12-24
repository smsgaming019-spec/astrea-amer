<x-layouts.site :title="__('web.how.title')" page="how">
    <section class="page-hero t-ink sheet" data-theme="dark" aria-labelledby="hw-h">
        <div class="wrap page-hero__grid">
            <div class="head">
                <p class="eyebrow" data-enter>{{ __('web.how.eyebrow') }}</p>
                <h1 class="display" id="hw-h" data-enter>{{ __('web.how.headline') }}</h1>
                <p class="lede" data-enter>{{ __('web.how.lede') }}</p>
            </div>
            {{-- The route: card, managed address, page --}}
            <div class="page-hero__art">
                <svg class="route" viewBox="0 0 600 420" role="img" aria-labelledby="rt-t" data-route>
                    <title id="rt-t">{{ __('web.how.route_title') }}</title>
                    <use href="#card-black" x="0" y="150" width="170" height="107"/>
                    <path class="sc-dim" d="M182 203H262" data-route-line/>
                    <rect x="262" y="176" width="136" height="54" rx="12" fill="#f3f3f1" stroke="#e2e0dc"/>
                    <text x="330" y="208" text-anchor="middle" style="fill:#8a6a32">/c/7Q4N</text>
                    <path class="sc-dim" d="M398 203C440 203 440 110 480 110" data-route-line/>
                    <path class="sc-dim" d="M398 203C440 203 440 296 480 296" data-route-alt stroke-dasharray="3 4"/>
                    <rect x="480" y="78" width="120" height="64" rx="14" fill="#141213" stroke="#c39956" stroke-opacity=".5"/>
                    <text x="540" y="116" text-anchor="middle" style="fill:#fff">{{ __('web.how.your_page') }}</text>
                    <rect x="480" y="264" width="120" height="64" rx="14" fill="none" stroke="#c9c5c0" stroke-dasharray="3 4"/>
                    <text x="540" y="302" text-anchor="middle" style="fill:#66625f">{{ __('web.how.loyalty_card') }}</text>
                    <circle r="5" fill="#d6001c" data-route-dot cx="182" cy="203"/>
                    <text x="85" y="290" text-anchor="middle" class="sc-label">{{ __('web.how.the_card') }}</text>
                    <text x="330" y="258" text-anchor="middle" class="sc-label">{{ __('web.how.address') }}</text>
                    <text x="540" y="360" text-anchor="middle" class="sc-label">{{ __('web.how.changes') }}</text>
                </svg>
            </div>
        </div>
    </section>

    <section class="section t-ink" data-theme="dark" aria-labelledby="st-h" style="padding-top:0" data-mo-group>
        <div class="wrap">
            <h2 class="h2" id="st-h">{{ __('web.how.steps_title') }}</h2>
            <ol class="steps">
                @foreach (__('web.how.steps') as $i => [$h, $p])
                    <li class="step">
                        <x-site.motion :name="['setup', 'build', 'ship', 'tap'][$i] ?? 'links'" />
                        <span class="step__n">{{ sprintf('%02d', $i + 1) }}</span>
                        <h3>{{ $h }}</h3>
                        <p>{{ $p }}</p>
                    </li>
                @endforeach
            </ol>
            <p class="moments__pause"><button class="pausebtn" type="button" data-mo-pause aria-pressed="false" hidden><span>{{ __('web.pause') }}</span></button></p>
        </div>
    </section>

    <section class="section t-ink" data-theme="dark" id="nfc-technology" aria-labelledby="nfc-h">
        <div class="wrap">
            <div class="two">
                <div>
                    <p class="eyebrow">{{ __('web.how.nfc_eyebrow') }}</p>
                    <h2 class="h2" id="nfc-h">{{ __('web.how.nfc_title') }}</h2>
                </div>
                <div>
                    <p class="lede" style="max-width:46ch">{{ __('web.how.nfc_lede') }}</p>
                </div>
            </div>
            <div class="halfsec" data-halfsec>
                <h3 class="h4">{{ __('web.how.tap_title') }}</h3>
                <div class="halfsec__scale mt-3" aria-hidden="true"><span>0 s</span><span>≈ 0.5 s</span><i data-halfsec-bar></i></div>
                <ol class="halfsec__steps">
                    @foreach (__('web.how.tap_steps') as $i => [$h, $p])
                        <li><span class="step__n">{{ sprintf('%02d', $i + 1) }}</span><h3>{{ $h }}</h3><p>{{ $p }}</p></li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    <section class="section t-ink t-deep" data-theme="dark" aria-labelledby="ch-h">
        <div class="wrap">
            <div class="head">
                <h2 class="h2" id="ch-h">{{ __('web.how.chips_title') }}</h2>
                <p class="lede">{{ __('web.how.chips_lede') }}</p>
            </div>
            <div class="chips">
                @foreach ([['NTAG215', 'large', 504, '100%', 'ntag215'], ['NTAG213', 'small', 144, '28.6%', 'ntag213']] as [$name, $size, $bytes, $w, $key])
                    <article class="chip">
                        <p class="chip__name">{{ $name }}</p>
                        <p class="muted">{{ __('web.how.'.$size) }}</p>
                        <div class="mem" aria-hidden="true">
                            <div class="mem__bar"><i style="--w:{{ $w }}" data-mem></i></div>
                            <div class="mem__key"><span>{{ __('web.how.bytes', ['n' => $bytes]) }}</span></div>
                        </div>
                        <ul class="ticks">
                            @foreach (__('web.how.'.$key) as $item)<li>{{ $item }}</li>@endforeach
                        </ul>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section t-ink" data-theme="dark" aria-labelledby="mg-h">
        <div class="wrap two">
            <div>
                <p class="eyebrow">{{ __('web.how.managed_eyebrow') }}</p>
                <h2 class="h2" id="mg-h">{{ __('web.how.managed_title') }}</h2>
            </div>
            <div>
                <p class="lede" style="max-width:46ch">{{ __('web.how.managed_lede') }}</p>
                <h3 class="h4 mt-3">{{ __('web.how.protect_title') }}</h3>
                <ul class="ticks">
                    @foreach (__('web.how.protect') as $item)<li>{{ $item }}</li>@endforeach
                </ul>
            </div>
        </div>
    </section>

    <section class="section t-ink t-deep" data-theme="dark" id="limits" aria-labelledby="lm-h">
        <div class="wrap">
            <div class="head">
                <p class="eyebrow">{{ __('web.how.limits_eyebrow') }}</p>
                <h2 class="h2" id="lm-h">{{ __('web.how.limits_title') }}</h2>
            </div>
            <div class="two mt-3">
                <div>
                    <h3 class="h4">{{ __('web.how.cannot_title') }}</h3>
                    <ul class="ticks ticks--no">
                        @foreach (__('web.how.cannot') as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </div>
                <div>
                    <h3 class="h4">{{ __('web.how.count_title') }}</h3>
                    <ul class="ticks">
                        @foreach (__('web.how.count') as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="section t-ink" data-theme="dark" aria-labelledby="ph-h">
        <div class="wrap two">
            <div>
                <h2 class="h2" id="ph-h">{{ __('web.how.phones_title') }}</h2>
            </div>
            <div>
                <p class="lede" style="max-width:46ch">{{ __('web.how.phones_lede') }}</p>
                <p class="mt-2"><a class="link" href="{{ site_url('site.faq') }}"><span>{{ __('web.how.read_faq') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a></p>
            </div>
        </div>
    </section>
</x-layouts.site>
