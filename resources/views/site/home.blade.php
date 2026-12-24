<x-layouts.site :title="__('web.home.title')" :og-description="__('web.home.og_description')" page="home">
    {{-- 1. Hero: the card drawn apart, then tapped --}}
    <section class="hero t-ink sheet" data-theme="dark" aria-labelledby="hero-title">
        <div class="wrap hero__grid">
            <div class="hero__text">
                <p class="eyebrow" data-enter>
                    <span class="hero__tapglyph" data-lottie="/assets/lottie/tap.json" data-lottie-loop aria-hidden="true"><svg viewBox="0 0 48 48"><use href="#nfc"/></svg></span>
                    <span>{{ __('web.home.eyebrow') }}</span>
                </p>
                <h1 class="display" id="hero-title" data-split>{{ __('web.home.headline') }}</h1>
                <p class="lede" data-enter>{{ __('web.home.lede') }}</p>
                <div class="btn-row" data-enter>
                    <a class="btn" href="{{ site_url('site.how') }}" data-magnetic><span>{{ __('web.see_how') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
                    <a class="btn btn--ghost" href="{{ site_url('site.products') }}">{{ __('web.home.explore') }}</a>
                </div>
            </div>
            <div class="hero__stage" data-hero-stage>
                @include('site.partials.iso-hero')
            </div>
        </div>
        <div class="wrap hero__base">
            <button class="hero__replay" type="button" data-h-replay hidden>
                <svg aria-hidden="true"><use href="#i-replay"/></svg><span>{{ __('web.home.replay') }}</span>
            </button>
            <dl class="tblock" data-enter>
                <div><dt>{{ __('web.home.size') }}</dt><dd>85.6 × 54 mm</dd></div>
                <div><dt>{{ __('web.home.chip') }}</dt><dd>NTAG215</dd></div>
                <div><dt>{{ __('web.home.works') }}</dt><dd>{{ __('web.home.works_v') }}</dd></div>
            </dl>
        </div>
    </section>

    {{-- 2. Statement: words light up as the reader passes --}}
    <section class="statement section t-ink t-deep" data-theme="dark" aria-labelledby="st-title">
        <div class="wrap">
            <h2 class="statement__text" id="st-title" data-words>{{ __('web.home.statement') }}</h2>
            <div class="statement__meta">
                <span class="addr"><b>NFC</b><span>{{ __('web.home.statement_note') }}</span></span>
            </div>
        </div>
    </section>

    {{-- 3. The story of one tap (pinned on capable screens) --}}
    <section class="story t-ink sheet" data-theme="dark" data-story aria-labelledby="story-title">
        <div class="story__pin" data-story-pin>
            <div class="wrap story__layout">
                <div class="story__text">
                    <div class="head story__head">
                        <h2 class="h3" id="story-title">{{ __('web.home.story_title') }}</h2>
                        <p class="muted">{{ __('web.home.story_lede') }}</p>
                    </div>
                    <ol class="story__chapters">
                        @foreach (__('web.home.chapters') as $i => [$h, $p])
                            <li class="chapter @if ($i === 0) is-on @endif" data-chapter>
                                <span class="chapter__n">{{ sprintf('%02d', $i + 1) }}</span>
                                <h3 class="h4">{{ $h }}</h3>
                                <p>{{ $p }}</p>
                            </li>
                        @endforeach
                    </ol>
                    <div class="story__dots" aria-hidden="true"><i class="is-on"></i><i></i><i></i><i></i></div>
                </div>
                <div class="story__stage" data-story-stage>
                    <span class="story__rail" aria-hidden="true"><i data-story-rail></i></span>
                    <svg viewBox="0 0 600 600" role="img" aria-labelledby="story-art-t">
                        <title id="story-art-t">{{ __('web.home.story_art') }}</title>
                        <g data-s-card>
                            <ellipse class="sc-shadow" cx="300" cy="462" rx="190" ry="8"/>
                            <use href="#card-black" x="100" y="200" width="400" height="252"/>
                        </g>
                        <g data-s-notes>
                            <path class="sc-dim" d="M150 334V150H200" data-draw/>
                            <circle cx="150" cy="334" r="4" fill="#d6001c"/>
                            <text class="sc-label" x="208" y="154">{{ __('web.home.chip_inside') }}</text>
                            <path class="sc-dim" d="M408 300V112H350" data-draw/>
                            <circle cx="408" cy="300" r="4" fill="#141213" stroke="#fff" stroke-width="1.5"/>
                            <text class="sc-label" x="342" y="116" text-anchor="end">{{ __('web.home.qr') }}</text>
                            <path class="sc-dim" d="M100 490H500M100 482v16M500 482v16" data-draw/>
                            <text class="sc-label" x="300" y="522" text-anchor="middle">85.6 × 54 mm</text>
                        </g>
                        <g data-s-waves>
                            <path class="sc-wave" d="M352 366q8 20 0 40" opacity="0"/>
                            <path class="sc-wave" d="M362 352q13 34 0 68" opacity="0"/>
                            <path class="sc-wave" d="M372 338q18 48 0 96" opacity="0"/>
                        </g>
                        <g data-s-phone data-phone="story" transform="translate(420 90)" opacity="0"></g>
                        <g data-s-panel opacity="0">
                            <rect x="330" y="300" width="250" height="196" rx="20" fill="#ffffff" stroke="#e2e0dc"/>
                            <text x="352" y="336" class="sc-label" style="fill:#8a6a32">/c/7Q4N</text>
                            <text x="352" y="370" class="sc-label">{{ __('web.home.leads_to') }}</text>
                            <g data-s-dest-a><text x="352" y="398" font-size="18" font-weight="600" fill="#141213">{{ __('web.home.your_page') }}</text></g>
                            <g data-s-dest-b opacity="0"><text x="352" y="398" font-size="18" font-weight="600" fill="#141213">{{ __('web.home.loyalty_card') }}</text></g>
                            <line x1="352" y1="418" x2="558" y2="418" stroke="#e2e0dc"/>
                            <text x="352" y="446" class="sc-label">{{ __('web.home.nfc_taps') }}</text>
                            <text x="352" y="476" class="sc-label">{{ __('web.home.qr_scans') }}</text>
                            <path d="M470 446h0" stroke="#141213" stroke-width="6" stroke-linecap="round" data-s-bar="78"/>
                            <path d="M470 476h0" stroke="#c39956" stroke-width="6" stroke-linecap="round" data-s-bar="44"/>
                        </g>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. The objects, standing on one counter line --}}
    <section class="section t-ink t-deep" data-theme="dark" aria-labelledby="obj-title">
        <div class="wrap">
            <div class="head head--center">
                <h2 class="h2" id="obj-title">{{ __('web.home.objects_title') }}</h2>
            </div>
            <div class="lineup">
                <div class="lineup__row">
                    <article class="obj">
                        <div class="obj__art">
                            <svg viewBox="0 0 440 300" aria-hidden="true">
                                <ellipse cx="220" cy="296" rx="170" ry="6" fill="rgba(20,18,19,.14)" style="filter:blur(6px)"/>
                                <use href="#card-black" x="20" y="40" width="400" height="252"/>
                            </svg>
                        </div>
                        <div class="obj__cap"><h3>{{ __('web.home.black') }}</h3><p>{{ __('web.home.black_p') }}</p></div>
                    </article>
                    <article class="obj">
                        <div class="obj__art">
                            <svg viewBox="0 0 440 300" aria-hidden="true">
                                <ellipse cx="220" cy="296" rx="170" ry="6" fill="rgba(20,18,19,.12)" style="filter:blur(6px)"/>
                                <use href="#card-white" x="20" y="40" width="400" height="252"/>
                            </svg>
                        </div>
                        <div class="obj__cap"><h3>{{ __('web.home.white') }}</h3><p>{{ __('web.home.white_p') }}</p></div>
                    </article>
                    <article class="obj">
                        <div class="obj__art">
                            <div class="st3" aria-hidden="true">
                                <div class="st3__obj" data-st3>
                                    <div class="st3__shadow"></div>
                                    <div class="st3__base"><i class="st3__base-edge"></i></div>
                                    <div class="st3__panel">
                                        <i class="st3__edge st3__edge--l"></i><i class="st3__edge st3__edge--t"></i>
                                        <div class="st3__face"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="obj__cap"><h3>{{ __('web.home.stand') }}</h3><p>{{ __('web.home.stand_p') }}</p></div>
                    </article>
                </div>
            </div>
            <p class="center mt-2"><a class="link" href="{{ site_url('site.products') }}"><span>{{ __('web.home.see_products') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a></p>
        </div>
    </section>

    {{-- 5. Honest by design --}}
    <section class="section section--screen t-ink" data-theme="dark" aria-labelledby="honest-title">
        <div class="wrap honest__grid">
            <div class="head">
                <p class="eyebrow">{{ __('web.home.honest_eyebrow') }}</p>
                <h2 class="h2" id="honest-title">{{ __('web.home.honest_title') }}</h2>
                <p class="lede">{{ __('web.home.honest_lede') }}</p>
                <p><a class="link" href="{{ site_url('site.how') }}#limits"><span>{{ __('web.home.honest_link') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a></p>
            </div>
            <div>
                <svg class="flow" viewBox="0 0 640 440" role="img" aria-labelledby="flow-t" data-flow>
                    <title id="flow-t">{{ __('web.home.flow_title') }}</title>
                    <path class="flow__path flow__path--ok" d="M150 70C250 70 250 200 310 206"/>
                    <path class="flow__path flow__path--ok" d="M150 160C240 160 260 210 310 214"/>
                    <path class="flow__path" d="M150 280C240 280 260 226 310 224"/>
                    <path class="flow__path" d="M150 370C250 370 250 236 310 232"/>
                    <path class="flow__path flow__path--ok" d="M370 206C440 200 450 120 540 120"/>
                    <path class="flow__path flow__path--ok" d="M370 232C440 238 450 320 540 320"/>
                    <rect class="flow__gate" x="310" y="176" width="60" height="88" rx="14"/>
                    <use href="#mark" x="322" y="202" width="36" height="36" color="#c39956"/>
                    <text x="0" y="66">{{ __('web.home.flow_nfc') }}</text>
                    <text x="0" y="156">{{ __('web.home.flow_qr') }}</text>
                    <text x="0" y="276" class="flow__muted">{{ __('web.home.flow_robot') }}</text>
                    <text x="0" y="366" class="flow__muted">{{ __('web.home.flow_preview') }}</text>
                    <text x="552" y="114">NFC</text>
                    <text x="552" y="132" class="flow__muted">{{ __('web.home.counted') }}</text>
                    <text x="552" y="314">QR</text>
                    <text x="552" y="332" class="flow__muted">{{ __('web.home.counted') }}</text>
                    <path class="flow__x" d="M296 250l10 10m0-10l-10 10"/>
                    <text x="340" y="296" text-anchor="middle" class="flow__muted">{{ __('web.home.left_out') }}</text>
                    <g data-flow-dots></g>
                </svg>
                <p class="mt-1"><button class="pausebtn" type="button" data-flow-pause aria-pressed="false"><span>{{ __('web.pause') }}</span></button></p>
            </div>
        </div>
    </section>

    {{-- 6. What customers see: six small drawings that move --}}
    <section class="section t-ink t-deep" data-theme="dark" aria-labelledby="moments-title" data-mo-group>
        <div class="wrap">
            <div class="head">
                <h2 class="h2" id="moments-title">{{ __('web.home.moments_title') }}</h2>
                <p class="lede">{{ __('web.home.moments_lede') }}</p>
            </div>
            <ul class="moments" role="list">
                @foreach (__('web.home.moments') as $name => [$h, $p])
                    <li class="moment">
                        <x-site.motion :name="$name" />
                        <h3>{{ $h }}</h3>
                        <p>{{ $p }}</p>
                    </li>
                @endforeach
            </ul>
            <p class="moments__pause"><button class="pausebtn" type="button" data-mo-pause aria-pressed="false" hidden><span>{{ __('web.pause') }}</span></button></p>
        </div>
    </section>

    {{-- 7. Bundles teaser --}}
    <section class="section t-ink" data-theme="dark" aria-labelledby="bundles-title">
        <div class="wrap bundles__grid">
            <div class="head">
                <h2 class="h2" id="bundles-title">{{ __('web.home.bundles_title') }}</h2>
                <p class="lede">{{ __('web.home.bundles_lede') }}</p>
                <p><a class="link" href="{{ site_url('site.bundles') }}"><span>{{ __('web.nav.bundles') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a></p>
            </div>
            <div>
                <div class="plan">
                    <div class="plan__head"><h3 class="plan__name">{{ __('web.bundle_names.base') }}</h3><span class="switch is-on" aria-hidden="true"></span><span class="sr-only">{{ __('web.home.included') }}</span></div>
                    <ul class="plan__list">
                        @foreach (__('web.home.base_items') as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </div>
                @foreach (['loyalty', 'marketing', 'engagement'] as $key)
                    <a class="plan tile" href="{{ site_url('site.bundles') }}#{{ $key }}" style="display:block">
                        <div class="plan__head"><h3 class="plan__name">{{ __('web.bundle_names.'.$key) }}</h3><span class="switch" data-switch aria-hidden="true"></span></div>
                        <ul class="plan__list">
                            @foreach (__('web.home.'.$key.'_items') as $item)<li>{{ $item }}</li>@endforeach
                        </ul>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 7. Closing call --}}
    @include('site._cta', ['tone' => 't-ink t-deep', 'arc' => true, 'second' => ['site.demos', 'web.try_demos']])
</x-layouts.site>
