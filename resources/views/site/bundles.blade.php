<x-layouts.site :title="__('site.bundles.title').' — ASTREA'" page="bundles">
    @include('site._hero', ['eyebrow' => __('site.bundles.eyebrow'), 'headline' => __('site.bundles.headline'), 'lede' => __('site.bundles.lede')])

    <section class="plans" data-theme="light">
        <div class="wrap">
            <article class="plan plan--base" data-reveal>
                <div>
                    <p class="eyebrow eyebrow--ink">00</p>
                    <h2 class="h2">{{ __('site.bundles.base_title') }}</h2>
                </div>
                <ul class="ticks">@foreach (__('site.bundles.base_items') as $line)<li>{{ $line }}</li>@endforeach</ul>
            </article>
            @foreach ($bundles as $i => $bundle)
                <article class="plan" data-reveal>
                    <div>
                        <p class="eyebrow eyebrow--ink">0{{ $i + 1 }}</p>
                        <h2 class="h2">{{ $bundle->label }}</h2>
                        <span class="tag">{{ __('site.bundles.bundle_status') }}</span>
                    </div>
                    <div>
                        @if ($bundle->description_en || $bundle->description_ar)
                            <p class="plan__desc">{{ app()->getLocale() === 'ar' ? ($bundle->description_ar ?: $bundle->description_en) : ($bundle->description_en ?: $bundle->description_ar) }}</p>
                        @endif
                        <ul class="ticks">@foreach ($bundle->features as $f)<li>{{ $f->label }}</li>@endforeach</ul>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="pricing" id="pricing" data-theme="dark">
        <div class="wrap">
            <h2 class="h2" data-split>{{ __('site.bundles.pricing_title') }}</h2>
            <dl class="pricing__list">
                @php $rows = [[__('site.bundles.base_title'), $basePrices]]; foreach ($bundles as $b) { $rows[] = [$b->label, $bundlePrices[$b->id] ?? collect()]; } @endphp
                @foreach ($rows as [$name, $prices])
                    <div class="pricing__row" data-reveal>
                        <dt>{{ $name }}</dt>
                        <dd>
                            @forelse ($prices as $p)
                                <span class="pricing__amount">{{ number_format((float) $p->amount, (float) $p->amount == floor((float) $p->amount) ? 0 : 2) }} <small>{{ $p->currency }}</small></span>
                                <span class="pricing__per">{{ __('site.bundles.per.'.$p->period) }}</span>
                            @empty
                                <span class="pricing__request">{{ __('site.bundles.price_on_request') }}</span>
                            @endforelse
                        </dd>
                    </div>
                @endforeach
            </dl>
            <p class="fine">{{ __('site.bundles.pricing_note') }}</p>
        </div>
    </section>

    @include('site._cta')
</x-layouts.site>
