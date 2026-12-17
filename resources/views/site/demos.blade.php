<x-layouts.site :title="__('demo.index.title').' — ASTREA'" page="demos">
    @push('head')@vite(['resources/css/demo.css'])@endpush
    @include('site._hero', ['eyebrow' => __('demo.index.eyebrow'), 'headline' => __('demo.index.headline'), 'lede' => __('demo.index.lede')])

    <section class="demo-index" data-theme="light">
        <div class="wrap">
            @foreach (\App\Support\Demo\DemoData::BUNDLES as $i => $key)
                <a href="{{ site_url('site.demo', ['bundle' => $key]) }}" class="demo-index__row" data-reveal>
                    <span class="eyebrow eyebrow--ink">0{{ $i + 1 }}</span>
                    <span class="demo-index__body">
                        <span class="h2">{{ $bundles[$key]->label ?? __('demo.'.$key.'.name') }}</span>
                        <span class="demo-index__text">{{ __('demo.'.$key.'.summary') }}</span>
                    </span>
                    <span class="demo-index__go" aria-hidden="true">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span>
                </a>
            @endforeach
            <p class="fine">{{ __('demo.isolation') }}</p>
        </div>
    </section>

    @include('site._cta')
</x-layouts.site>
