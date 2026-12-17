<x-layouts.site :title="__('site.features_page.title').' — ASTREA'" :description="__('site.features_page.lede')" page="features">
    @include('site._hero', ['eyebrow' => __('site.features_page.eyebrow'), 'headline' => __('site.features_page.headline'), 'lede' => __('site.features_page.lede')])

    <section class="plans" data-theme="light">
        <div class="wrap">
            <article class="plan plan--base" data-reveal>
                <div>
                    <p class="eyebrow eyebrow--ink">00</p>
                    <h2 class="h2">{{ __('site.bundles.base_title') }}</h2>
                    <span class="tag">{{ __('site.features_page.included') }}</span>
                </div>
                <ul class="ticks">@foreach (__('site.features_page.base') as $line)<li>{{ $line }}</li>@endforeach</ul>
            </article>
            @foreach (\App\Support\Demo\DemoData::BUNDLES as $i => $key)
                @php $bundle = $bundles[$key] ?? null; @endphp
                <article class="plan" data-reveal>
                    <div>
                        <p class="eyebrow eyebrow--ink">0{{ $i + 1 }}</p>
                        <h2 class="h2">{{ $bundle?->label ?? __('demo.'.$key.'.name') }}</h2>
                        <a href="{{ site_url('site.demo', ['bundle' => $key]) }}" class="tag" style="text-decoration: none">{{ __('site.features_page.try_demo') }}</a>
                    </div>
                    <ul class="ticks">@foreach (__('site.features_page.'.$key) as $line)<li>{{ $line }}</li>@endforeach</ul>
                </article>
            @endforeach
        </div>
    </section>

    <section class="two-lists" data-theme="light">
        <div class="wrap two-lists__grid">
            <div>
                <h2 class="h2" data-split>{{ __('site.features_page.trust_title') }}</h2>
                <ul class="ticks">@foreach (__('site.features_page.trust') as $line)<li data-reveal>{{ $line }}</li>@endforeach</ul>
            </div>
            <div>
                <h2 class="h2" data-split>{{ __('site.features_page.not_title') }}</h2>
                <ul class="ticks ticks--muted">@foreach (__('site.features_page.not') as $line)<li data-reveal>{{ $line }}</li>@endforeach</ul>
            </div>
        </div>
    </section>

    @include('site._cta')
</x-layouts.site>
