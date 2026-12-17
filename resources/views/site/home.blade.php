<x-layouts.site :title="__('site.home.title')" page="home" :intro="true">

    {{-- Hero: one sentence, one object. The card responds to the pointer. --}}
    <section class="hero" data-theme="dark">
        <svg class="ascent" viewBox="0 0 800 800" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            @for ($i = 0; $i < 7; $i++)<line x1="{{ 80 + $i * 130 }}" y1="800" x2="{{ 80 + $i * 130 + 520 }}" y2="0" />@endfor
        </svg>
        <div class="wrap hero__grid">
            <div class="hero__copy">
                <p class="eyebrow" data-reveal>{{ __('site.home.eyebrow') }}</p>
                <h1 class="display" data-split>{{ __('site.home.headline') }}</h1>
                <p class="lede" data-reveal>{{ __('site.home.lede') }}</p>
                <div class="hero__actions" data-reveal>
                    <a href="#story" class="btn-site btn-site--gold magnetic" data-magnetic><span>{{ __('site.home.cta_primary') }}</span></a>
                    <a href="{{ site_url('site.products') }}" class="link-arrow">{{ __('site.home.cta_secondary') }}</a>
                </div>
            </div>
            <div class="hero__stage stage" data-three="hero" aria-hidden="true">
                <x-site.card tone="black" :qr="$cardQr" class="stage__fallback" />
                <span class="stage__loading">{{ __('site.loading_3d') }}</span>
            </div>
        </div>
        <span class="scroll-cue" aria-hidden="true"><span>{{ __('site.scroll') }}</span><i></i></span>
    </section>

    {{-- Statement --}}
    <section class="statement" data-theme="light">
        <div class="wrap">
            <p class="statement__text" data-split>{{ __('site.home.statement') }}</p>
        </div>
    </section>

    {{-- Scroll-driven story: card → tap → page → control. The stage stays while the chapters pass. --}}
    <section class="story" id="story" data-theme="dark" data-story>
        <div class="story__sticky">
            <div class="story__stage stage" data-three="story" data-screen="{{ json_encode(__('site.screen'), JSON_UNESCAPED_UNICODE) }}" aria-hidden="true">
                <div class="story__fallback stage__fallback">
                    <x-site.card tone="black" :qr="$cardQr" />
                    <div class="pphone" aria-hidden="true">
                        <div class="pphone__screen">
                            <span class="pphone__title">{{ __('site.screen.title') }}</span>
                            <span></span><span></span><span></span><span></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="story__progress" aria-hidden="true"><i data-story-progress></i></div>
        </div>
        <div class="story__chapters">
            <p class="eyebrow story__label">{{ __('site.home.story_label') }}</p>
            @foreach (__('site.home.chapters') as $i => $ch)
                <article class="chapter" data-chapter="{{ $i }}">
                    <span class="chapter__n">{{ $ch['n'] }}</span>
                    <h2 class="chapter__title">{{ $ch['title'] }}</h2>
                    <p class="chapter__text">{{ $ch['text'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Objects --}}
    <section class="objects" data-theme="light">
        <div class="wrap">
            <div class="section-head">
                <p class="eyebrow eyebrow--ink" data-reveal>{{ __('site.home.products_label') }}</p>
                <h2 class="h2" data-split>{{ __('site.home.products_title') }}</h2>
            </div>
            <ol class="objects__list">
                @foreach (__('site.home.products') as $i => $p)
                    <li class="objects__item" data-reveal>
                        <span class="objects__n">0{{ $i + 1 }}</span>
                        <div class="objects__visual">
                            @if ($i === 0)
                                <x-site.card tone="black" :qr="$cardQr" />
                            @elseif ($i === 1)
                                <x-site.card tone="white" :qr="$cardQr" />
                            @else
                                <div class="pstand"><x-site.card tone="white" :qr="$cardQr" /></div>
                            @endif
                        </div>
                        <h3 class="objects__name">{{ $p['name'] }}</h3>
                        <p class="objects__text">{{ $p['text'] }}</p>
                    </li>
                @endforeach
            </ol>
            <a href="{{ site_url('site.products') }}" class="link-arrow link-arrow--ink">{{ __('site.home.products_link') }}</a>
        </div>
    </section>

    {{-- Honesty --}}
    <section class="honest" data-theme="dark">
        <div class="wrap honest__grid">
            <div>
                <p class="eyebrow" data-reveal>{{ __('site.home.honest_label') }}</p>
                <h2 class="h2" data-split>{{ __('site.home.honest_title') }}</h2>
            </div>
            <div>
                <p class="lede" data-reveal>{{ __('site.home.honest_text') }}</p>
                <a href="{{ site_url('site.how') }}#limits" class="link-arrow" data-reveal>{{ __('site.home.honest_link') }}</a>
            </div>
        </div>
    </section>

    {{-- Bundles (from the database; honest status) --}}
    <section class="bundles-teaser" data-theme="light">
        <div class="wrap">
            <div class="section-head">
                <p class="eyebrow eyebrow--ink" data-reveal>{{ __('site.home.bundles_label') }}</p>
                <h2 class="h2" data-split>{{ __('site.home.bundles_title') }}</h2>
                <p class="lede lede--ink" data-reveal>{{ __('site.home.bundles_text') }}</p>
            </div>
            <ul class="rows">
                @foreach ($bundles as $i => $bundle)
                    <li class="rows__item" data-reveal>
                        <span class="rows__n">0{{ $i + 1 }}</span>
                        <span class="rows__title">{{ $bundle->label }}</span>
                        <span class="rows__meta">{{ $bundle->features->map->label->join(' · ') }}</span>
                        <span class="tag">{{ __('site.home.in_development') }}</span>
                    </li>
                @endforeach
            </ul>
            <a href="{{ site_url('site.bundles') }}" class="link-arrow link-arrow--ink">{{ __('site.home.bundles_link') }}</a>
        </div>
    </section>

    @include('site._cta')
</x-layouts.site>
