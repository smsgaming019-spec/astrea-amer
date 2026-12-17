<x-layouts.site :title="__('site.about.title').' — ASTREA'" page="about">
    @include('site._hero', ['eyebrow' => __('site.about.eyebrow'), 'headline' => __('site.about.headline'), 'lede' => __('site.about.lede')])

    <section class="mark-story" data-theme="light">
        <div class="wrap mark-story__grid">
            <div class="mark-story__mark" data-reveal><x-brand.logo variant="symbol" tone="ink" /></div>
            <div>
                <h2 class="h2" data-split>{{ __('site.about.mark_title') }}</h2>
                <p class="lede lede--ink" data-reveal>{{ __('site.about.mark_text') }}</p>
            </div>
        </div>
    </section>

    <section class="values" data-theme="dark">
        <div class="wrap">
            <h2 class="h2" data-split>{{ __('site.about.values_title') }}</h2>
            <dl class="values__list">
                @foreach (__('site.about.values') as $v)
                    <div data-reveal><dt>{{ $v['k'] }}</dt><dd>{{ $v['v'] }}</dd></div>
                @endforeach
            </dl>
        </div>
    </section>

    @include('site._cta')
</x-layouts.site>
