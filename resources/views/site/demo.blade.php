@php
    $ar = app()->getLocale() === 'ar';
    $keys = \App\Support\Demo\DemoData::BUNDLES;
    $n = array_search($bundle, $keys, true) + 1;
    $name = $bundleModel?->label ?? __('demo.'.$bundle.'.name');
    $c = $demo['colors'];
    $payload = json_encode(['bundle' => $bundle, 'data' => $demo, 'rtl' => $ar, 'i18n' => __('demo.js')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
@endphp
<x-layouts.site :title="$name.' — '.__('demo.index.title').' — ASTREA'" :description="__('demo.'.$bundle.'.summary')" page="demo">
    @include('site._hero', ['eyebrow' => __('demo.eyebrow', ['n' => '0'.$n]), 'headline' => __('demo.'.$bundle.'.headline'), 'lede' => __('demo.'.$bundle.'.lede')])

    <section class="demo" data-theme="light" data-demo="{{ $bundle }}">
        <div class="wrap">
            <div class="demo-bar">
                <nav class="demo-tabs" aria-label="{{ __('demo.index.title') }}">
                    @foreach ($keys as $k)
                        <a href="{{ site_url('site.demo', ['bundle' => $k]) }}" @if($k === $bundle) aria-current="page" @endif>{{ __('demo.'.$k.'.name') }}</a>
                    @endforeach
                </nav>
                <div class="demo-bar__end">
                    <span class="tag">{{ __('demo.sample_tag') }}</span>
                    <button type="button" class="demo-reset" data-reset>{{ __('demo.reset') }}</button>
                </div>
            </div>

            <div class="demo-grid">
                <figure class="device" aria-label="{{ __('demo.phone_label') }}">
                    <div class="device__frame">
                        <span class="device__notch" aria-hidden="true"></span>
                        <div class="ps" data-lenis-prevent data-phone dir="{{ $ar ? 'rtl' : 'ltr' }}"
                             style="--bg: {{ $c['background'] }}; --fg: {{ $c['text'] }}; --ac: {{ $c['accent'] }};">
                            @include('site.demo.'.$bundle.'-phone')
                        </div>
                        <div class="ps-toast" data-toast role="status" aria-live="polite" hidden></div>
                    </div>
                    <figcaption class="device__cap">{{ __('demo.phone_caption') }}</figcaption>
                </figure>

                <div class="demo-side">
                    <section class="demo-steps" aria-labelledby="steps-title">
                        <h2 id="steps-title" class="eyebrow eyebrow--ink">{{ __('demo.try_title') }}</h2>
                        <ol>
                            @foreach (__('demo.'.$bundle.'.steps') as $i => $step)
                                <li data-step="{{ $i }}">{{ $step }}</li>
                            @endforeach
                        </ol>
                    </section>
                    <section class="owner" aria-labelledby="owner-title">
                        <header class="owner__head">
                            <h2 id="owner-title" class="h3">{{ __('demo.owner_title') }}</h2>
                            <p>{{ __('demo.'.$bundle.'.owner_lede') }}</p>
                        </header>
                        @include('site.demo.'.$bundle.'-owner')
                    </section>
                </div>
            </div>
        </div>
    </section>

    <section class="demo-truth" data-theme="dark">
        <div class="wrap">
            <h2 class="h2" data-split>{{ __('demo.truth_title') }}</h2>
            <ul class="ticks">@foreach (__('demo.'.$bundle.'.truth') as $line)<li>{{ $line }}</li>@endforeach</ul>
            <p class="fine">{{ __('demo.isolation') }}</p>
        </div>
    </section>

    <script type="application/json" id="demo-data">{!! $payload !!}</script>
    @push('head')@vite(['resources/css/demo.css', 'resources/js/demo.js'])@endpush
    @include('site._cta')
</x-layouts.site>
