<x-layouts.site :title="__('site.how.title').' — ASTREA'" page="how">
    @include('site._hero', ['eyebrow' => __('site.how.eyebrow'), 'headline' => __('site.how.headline'), 'lede' => __('site.how.lede')])

    <section class="steps" data-theme="light">
        <div class="wrap">
            <ol class="steps__list">
                @foreach (__('site.how.steps') as $s)
                    <li class="steps__item" data-reveal>
                        <span class="steps__n">{{ $s['n'] }}</span>
                        <h2 class="h3">{{ $s['title'] }}</h2>
                        <p>{{ $s['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="explain" data-theme="dark">
        <div class="wrap explain__grid">
            <h2 class="h2" data-split>{{ __('site.how.nfc_title') }}</h2>
            <p class="lede" data-reveal>{{ __('site.how.nfc_text') }}</p>
        </div>
    </section>

    <section class="two-lists" id="limits" data-theme="light">
        <div class="wrap two-lists__grid">
            <div>
                <h2 class="h2" data-split>{{ __('site.how.limits_title') }}</h2>
                <ul class="ticks ticks--muted">
                    @foreach (__('nfc.limits') as $line)<li data-reveal>{{ $line }}</li>@endforeach
                </ul>
            </div>
            <div>
                <h2 class="h2" data-split>{{ __('site.how.count_title') }}</h2>
                <ul class="ticks">
                    @foreach (__('site.how.count') as $line)<li data-reveal>{{ $line }}</li>@endforeach
                </ul>
            </div>
        </div>
    </section>

    @include('site._cta')
</x-layouts.site>
