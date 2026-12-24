<x-layouts.site :title="__('web.bundles.title')" page="bundles">
    @php
        // The plan catalog (App\Support\PlanCatalog) and the current prices. Nothing here is invented.
        $plans = \App\Support\PlanCatalog::plans();
        $money = fn ($p) => number_format((float) $p->amount, (float) $p->amount == floor((float) $p->amount) ? 0 : 2);
        $demos = \App\Http\Controllers\Dashboard\PlanController::DEMOS;
    @endphp
    <section class="page-hero t-ink sheet" data-theme="dark" aria-labelledby="bd-h">
        <div class="wrap page-hero__grid">
            <div class="head">
                <p class="eyebrow" data-enter>{{ __('web.bundles.eyebrow') }}</p>
                <h1 class="display" id="bd-h" data-enter>{{ __('web.bundles.headline') }}</h1>
                <p class="lede" data-enter>{{ __('web.bundles.lede') }}</p>
            </div>
            {{-- Switches: each plan switches on everything below it --}}
            <div class="page-hero__art" aria-hidden="true">
                @foreach ($plans as $i => $plan)
                    <div class="plan" data-demo-switch="{{ $i }}"><div class="plan__head"><span class="plan__name">{{ $plan->label }}</span><span @class(['switch', 'is-on' => $i === 0])></span></div></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section t-ink t-deep" data-theme="dark" id="features" aria-labelledby="ft-h" data-mo-group>
        <div class="wrap">
            <div class="head">
                <p class="eyebrow">{{ __('web.bundles.features_eyebrow') }}</p>
                <h2 class="h2" id="ft-h">{{ __('web.bundles.features_title') }}</h2>
                <p class="lede">{{ __('web.bundles.features_lede') }}</p>
            </div>
            <div class="bundle-list">
                @foreach ($plans as $i => $plan)
                    @php $monthly = ($bundlePrices[$plan->id] ?? collect())->firstWhere('period', 'monthly'); @endphp
                    <article class="bundle t-ink" id="{{ $plan->key }}">
                        <div class="bundle__head">
                            <span class="bundle__n">{{ trans_choice('plans.benefits_count', \App\Support\PlanCatalog::benefitCount($plan->key), ['count' => \App\Support\PlanCatalog::benefitCount($plan->key)]) }}</span>
                            <h3>{{ $plan->label }}</h3>
                            <span @class(['tag', 'tag--live' => $i === 0])>@if ($monthly){{ $money($monthly) }} {{ $monthly->currency }} {{ __('plans.per_month') }}@else{{ __('plans.price_on_request') }}@endif</span>
                            @if ($demos[$plan->key] ?? null)
                                <a class="link" href="{{ site_url('site.demos') }}#{{ $demos[$plan->key] }}"><span>{{ __('web.try_demo') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
                            @endif
                            @if ($scene = ['essential' => 'scan', 'growth' => 'poll', 'premium' => 'points'][$plan->key] ?? null)<x-site.motion :name="$scene" />@endif
                        </div>
                        <div class="bundle__body">
                        <p>{{ __('plans.tagline.'.$plan->key) }}</p>
                        @foreach (\App\Support\PlanCatalog::GROUPS as $group => $tier)
                            @continue($tier !== $plan->tier)
                            <p class="eyebrow mt-2">{{ __('plans.groups.'.$group) }}</p>
                            <ul class="ticks">
                                @foreach (\App\Support\PlanCatalog::benefits()->where('group', $group) as $item)<li>{{ $item['text'] }}</li>@endforeach
                            </ul>
                        @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="moments__pause"><button class="pausebtn" type="button" data-mo-pause aria-pressed="false" hidden><span>{{ __('web.pause') }}</span></button></p>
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

    <section class="section t-ink" data-theme="dark" id="pricing" aria-labelledby="pc-h">
        <div class="wrap two">
            <div>
                <h2 class="h2" id="pc-h">{{ __('web.bundles.pricing') }}</h2>
                <p class="lede mt-1">{{ __('web.bundles.pricing_lede') }}</p>
                <p class="fine mt-1 maxw-30">{{ __('web.bundles.pricing_note') }}</p>
                <div class="btn-row mt-2"><a class="btn" href="{{ site_url('site.contact') }}" data-magnetic><span>{{ __('web.bundles.quote') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a></div>
            </div>
            <dl class="specs">
                @php
                    $rows = $plans->map(fn ($plan) => [$plan->label, ($bundlePrices[$plan->id] ?? collect())->sortBy(fn ($p) => $p->period === 'monthly' ? 0 : 1)])->all();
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
