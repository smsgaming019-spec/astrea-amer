<x-layouts.admin :title="__('admin.bundles')" :purpose="__('admin.bundles_purpose')">
    <x-slot:actions><a href="{{ route('admin.prices.index') }}" class="btn btn-quiet">{{ __('admin.nav_prices') }}</a></x-slot:actions>

    <div class="space-y-12">
        @foreach ($bundles as $bundle)
            <section class="border-t border-ink pt-5 grid md:grid-cols-[1fr_16rem] gap-8">
                <div>
                    <div class="flex items-baseline gap-4">
                        <h2 class="text-[20px] font-semibold tracking-tight">{{ app()->getLocale() === 'ar' ? $bundle->name_ar : $bundle->label }}</h2>
                        <x-admin.status :value="$bundle->is_active ? 'active' : 'inactive'" />
                    </div>
                    <p class="text-mute mt-1 max-w-[60ch]">{{ (app()->getLocale() === 'ar' ? $bundle->description_ar : $bundle->description_en) ?: __('admin.no_description') }}</p>
                    @if ($bundle->isPlan())
                        <p class="text-[13px] mt-2">{{ trans_choice('plans.benefits_count', \App\Support\PlanCatalog::benefitCount($bundle->key), ['count' => \App\Support\PlanCatalog::benefitCount($bundle->key)]) }} · {{ __('plans.tagline.'.$bundle->key) }}</p>
                    @else
                        <p class="text-[13px] mt-2 text-mute">{{ __('admin.retired_bundle') }}</p>
                    @endif
                    @if ($demo = \App\Http\Controllers\Dashboard\PlanController::DEMOS[$bundle->key] ?? null)
                        <x-demo.buttons :bundle="$bundle" :demo="$demo" class="mt-4" />
                    @endif
                    <h3 class="section-label mt-6 mb-3">{{ __('admin.features') }}</h3>
                    @if ($bundle->features->isEmpty())
                        <p class="text-mute">{{ __('admin.bundle_empty') }}</p>
                    @else
                        <ul class="mini-grid" role="list">
                            @foreach ($bundle->features as $f)
                                <li><strong>{{ app()->getLocale() === 'ar' ? $f->name_ar : $f->label }}</strong>@if ($text = app()->getLocale() === 'ar' ? $f->description_ar : $f->description_en)<span>{{ $text }}</span>@endif<a href="{{ route('admin.features.edit', $f) }}">{{ __('admin.edit') }}<span class="sr-only"> — {{ $f->label }}</span></a></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <div>
                    <p class="section-label mb-2">{{ __('admin.current_prices') }}</p>
                    @forelse ($prices[$bundle->id] ?? [] as $p)
                        <p class="tabular-nums">{{ fmt_money($p->amount, $p->currency) }} <span class="text-mute text-[12px]">/ {{ __('admin.period.'.$p->period) }}</span></p>
                    @empty
                        <p class="text-mute text-[13px]">{{ __('admin.no_price') }}</p>
                    @endforelse
                    <p class="mt-4"><a href="{{ route('admin.bundles.edit', $bundle) }}" class="btn btn-quiet">{{ __('admin.edit_bundle') }}</a></p>
                </div>
            </section>
        @endforeach

        <section class="border-t border-ink pt-5">
            <h2 class="section-label mb-2">{{ __('admin.core_features') }}</h2>
            <p class="text-mute text-[13px] mb-3">{{ __('admin.core_features_text') }}</p>
            <ul class="mini-grid" role="list">
                @foreach ($features->where('is_core', true) as $f)
                    <li><strong>{{ app()->getLocale() === 'ar' ? $f->name_ar : $f->label }}</strong><a href="{{ route('admin.features.edit', $f) }}">{{ __('admin.edit') }}<span class="sr-only"> — {{ $f->label }}</span></a></li>
                @endforeach
            </ul>
            @php $base = $prices[0] ?? collect(); @endphp
            <p class="section-label mt-5 mb-2">{{ __('admin.base_plan') }}</p>
            @forelse ($base as $p)
                <p class="tabular-nums">{{ fmt_money($p->amount, $p->currency) }} <span class="text-mute text-[12px]">/ {{ __('admin.period.'.$p->period) }}</span></p>
            @empty
                <p class="text-mute text-[13px]">{{ __('admin.no_price') }}</p>
            @endforelse
        </section>

        @php $unassigned = $features->where('is_core', false)->filter(fn ($f) => $bundles->every(fn ($b) => ! $b->features->contains('id', $f->id))); @endphp
        @if ($unassigned->isNotEmpty())
            <section class="border-t border-signal pt-5">
                <h2 class="section-label text-signal mb-2">{{ __('admin.unassigned_features') }}</h2>
                <p class="text-[13px]">{{ $unassigned->pluck('label')->join(', ') }}</p>
            </section>
        @endif
    </div>
    <x-demo.dialog />
</x-layouts.admin>
