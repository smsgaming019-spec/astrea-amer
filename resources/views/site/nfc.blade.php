<x-layouts.site :title="__('site.nfc_page.title').' — ASTREA'" :description="__('site.nfc_page.lede')" page="nfc">
    @include('site._hero', ['eyebrow' => __('site.nfc_page.eyebrow'), 'headline' => __('site.nfc_page.headline'), 'lede' => __('site.nfc_page.lede')])

    <section class="steps" data-theme="light">
        <div class="wrap">
            <h2 class="h2" data-split>{{ __('site.nfc_page.tap_title') }}</h2>
            <ol class="steps__list" style="margin-top: clamp(2rem, 5vw, 4rem)">
                @foreach (__('site.nfc_page.tap_steps') as $i => [$title, $text])
                    <li class="steps__item" data-reveal>
                        <span class="steps__n">0{{ $i + 1 }}</span>
                        <h3 class="h3">{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="plans" data-theme="light">
        <div class="wrap">
            <h2 class="h2" data-split>{{ __('site.nfc_page.chips_title') }}</h2>
            @foreach (__('site.nfc_page.chips') as [$name, $where, $points])
                <article class="plan" data-reveal style="margin-top: 2rem">
                    <div>
                        <p class="eyebrow eyebrow--ink">{{ $name }}</p>
                        <h3 class="h3">{{ $where }}</h3>
                    </div>
                    <ul class="ticks">@foreach ($points as $line)<li>{{ $line }}</li>@endforeach</ul>
                </article>
            @endforeach
        </div>
    </section>

    <section class="explain" data-theme="dark">
        <div class="wrap explain__grid">
            <h2 class="h2" data-split>{{ __('site.nfc_page.managed_title') }}</h2>
            <p class="lede" data-reveal>{{ __('site.nfc_page.managed_text') }}</p>
        </div>
    </section>

    <section class="two-lists" data-theme="light">
        <div class="wrap two-lists__grid">
            <div>
                <h2 class="h2" data-split>{{ __('site.nfc_page.loyalty_title') }}</h2>
                <ul class="ticks">@foreach (__('site.nfc_page.loyalty') as $line)<li data-reveal>{{ $line }}</li>@endforeach</ul>
            </div>
            <div>
                <h2 class="h2" data-split>{{ __('site.how.limits_title') }}</h2>
                <ul class="ticks ticks--muted">@foreach (__('nfc.limits') as $line)<li data-reveal>{{ $line }}</li>@endforeach</ul>
            </div>
        </div>
    </section>

    <section class="explain" data-theme="dark">
        <div class="wrap explain__grid">
            <h2 class="h2" data-split>{{ __('site.nfc_page.phones_title') }}</h2>
            <p class="lede" data-reveal>{{ __('site.nfc_page.phones_text') }}</p>
        </div>
    </section>

    @include('site._cta')
</x-layouts.site>
