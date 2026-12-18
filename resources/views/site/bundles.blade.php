<x-layouts.site :title="__('web.bundles.title')" page="bundles">
    @php
        // Only bundles the Super Admin keeps active are shown. Copy per bundle lives in lang/*/web.php.
        $shown = $bundles->filter(fn ($b) => in_array($b->key, ['loyalty', 'marketing', 'engagement'], true))->values();
        $money = fn ($p) => number_format((float) $p->amount, (float) $p->amount == floor((float) $p->amount) ? 0 : 2);
    @endphp
    <section class="page-hero t-light sheet" data-theme="light" aria-labelledby="bd-h">
        <div class="wrap page-hero__grid">
            <div class="head">
                <p class="eyebrow" data-enter>{{ __('web.bundles.eyebrow') }}</p>
                <h1 class="display" id="bd-h" data-enter>{{ __('web.bundles.headline') }}</h1>
                <p class="lede" data-enter>{{ __('web.bundles.lede') }}</p>
            </div>
            {{-- Switches: the base is always on, each bundle waits for a request --}}
            <div class="page-hero__art" aria-hidden="true">
                <div class="plan" data-demo-switch="0"><div class="plan__head"><span class="plan__name">{{ __('web.bundle_names.base') }}</span><span class="switch is-on"></span></div></div>
                @foreach ($shown as $i => $b)
                    <div class="plan" data-demo-switch="{{ $i + 1 }}"><div class="plan__head"><span class="plan__name">{{ __('web.bundle_names.'.$b->key) }}</span><span class="switch"></span></div></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section t-mist" data-theme="light" id="features" aria-labelledby="ft-h">
        <div class="wrap">
            <div class="head">
                <p class="eyebrow">{{ __('web.bundles.features_eyebrow') }}</p>
                <h2 class="h2" id="ft-h">{{ __('web.bundles.features_title') }}</h2>
                <p class="lede">{{ __('web.bundles.features_lede') }}</p>
            </div>
            <div class="bundle-list">
                <article class="bundle t-light" id="base">
                    <div class="bundle__head">
                        <span class="bundle__n">{{ __('web.bundles.always_on') }}</span>
                        <h3>{{ __('web.bundle_names.base') }}</h3>
                        <span class="tag tag--live">{{ __('web.bundles.included') }}</span>
                    </div>
                    <ul class="ticks">
                        @foreach (__('web.bundles.items.base') as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </article>
                @foreach ($shown as $i => $b)
                    <article class="bundle t-light" id="{{ $b->key }}">
                        <div class="bundle__head">
                            <span class="bundle__n">{{ __('web.bundles.bundle_n', ['n' => $i + 1]) }}</span>
                            <h3>{{ __('web.bundle_names.'.$b->key) }}</h3>
                            <span class="tag">{{ __('web.bundles.on_request') }}</span>
                            <a class="link" href="{{ site_url('site.demos') }}#{{ $b->key }}"><span>{{ __('web.try_demo') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
                        </div>
                        <ul class="ticks">
                            @foreach (__('web.bundles.items.'.$b->key) as $item)<li>{{ $item }}</li>@endforeach
                        </ul>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section t-ink" data-theme="dark" aria-labelledby="tr-h">
        <div class="wrap">
            <h2 class="h2" id="tr-h">{{ __('web.bundles.trust_title') }}</h2>
            <div class="two mt-3">
                <div>
                    <h3 class="h4">{{ __('web.bundles.does_title') }}</h3>
                    <ul class="ticks">
                        @foreach (__('web.bundles.does') as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </div>
                <div>
                    <h3 class="h4">{{ __('web.bundles.not_title') }}</h3>
                    <ul class="ticks ticks--no">
                        @foreach (__('web.bundles.not') as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="section t-light" data-theme="light" id="pricing" aria-labelledby="pc-h">
        <div class="wrap two">
            <div>
                <h2 class="h2" id="pc-h">{{ __('web.bundles.pricing') }}</h2>
                <p class="lede mt-1">{{ __('web.bundles.pricing_lede') }}</p>
                <p class="fine mt-1 maxw-30">{{ __('web.bundles.pricing_note') }}</p>
                <div class="btn-row mt-2"><a class="btn" href="{{ site_url('site.contact') }}" data-magnetic><span>{{ __('web.bundles.quote') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a></div>
            </div>
            <dl class="specs">
                @php
                    $rows = [[__('web.bundle_names.base'), $basePrices]];
                    foreach ($bundles as $b) {
                        $rows[] = [in_array($b->key, ['loyalty', 'marketing', 'engagement'], true) ? __('web.bundle_names.'.$b->key) : $b->label, $bundlePrices[$b->id] ?? collect()];
                    }
                @endphp
                @foreach ($rows as [$name, $prices])
                    <div>
                        <dt>{{ $name }}</dt>
                        <dd>
                            @forelse ($prices as $p)
                                <span class="price">{{ $money($p) }} {{ $p->currency }} <span class="muted">{{ \Illuminate\Support\Facades\Lang::has('web.bundles.period.'.$p->period) ? __('web.bundles.period.'.$p->period) : $p->period }}</span></span>@if (! $loop->last)<br>@endif
                            @empty
                                {{ __('web.bundles.price_on_request') }}
                            @endforelse
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>
</x-layouts.site>
