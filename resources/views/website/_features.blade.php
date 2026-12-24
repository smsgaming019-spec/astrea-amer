{{--
    Step 3 — Plan features, grouped like the plan sheet. Website blocks have their own on/off switch,
    position, How to use note and Configure link; tools without a block show whether the plan includes them.
    Locked rows name the minimum plan. Switches are checked again on the server.
--}}
@php
    use App\Support\PlanCatalog;
    use App\Support\Widgets;
    $tier = $plan?->tier ?? 0;
    $user = auth()->user();
    $featureNames = \App\Models\Feature::whereIn('key', collect(Widgets::TOOLS)->flatten())->get()->keyBy('key');
    $toolRoutes = ['themes' => null, 'campaigns' => 'dashboard.marketing.campaigns', 'polls' => null, 'analytics' => 'dashboard.analytics',
        'loyalty_card' => 'dashboard.loyalty.index', 'spin_wheel' => 'dashboard.loyalty.prizes', 'scratch_win' => 'dashboard.loyalty.prizes'];
    $toolPerms = ['campaigns' => 'campaigns.manage', 'analytics' => 'analytics.view', 'loyalty_card' => 'page.edit', 'spin_wheel' => 'prizes.manage', 'scratch_win' => 'prizes.manage'];
    $ent = app(\App\Services\EntitlementService::class);
    $planName = fn (?string $key) => $key ? __('plans.name.'.$key) : '—';
@endphp

<div class="plan-now mt-6" @if ($pending && ! $admin) data-plan-watch="{{ route('dashboard.plans.status') }}" data-plan-key="{{ $plan?->key }}" data-request-status="pending" data-approved-text="{{ __('owner.plan_now_active') }}" data-rejected-text="{{ __('owner.plan_request_was_rejected') }}" data-reload-text="{{ __('website.features.reload') }}" @endif>
    <p class="site-links__label">{{ __('owner.your_plan') }}</p>
    <p class="mt-1 text-[18px] font-semibold">{{ $plan?->label ?? __('owner.no_plan_yet') }}</p>
    @if ($planSub?->expires_at)
        <p class="text-[13px] text-mute mt-1">{{ __('owner.plan_renews', ['date' => fmt_date($planSub->expires_at, false, $business->timezone)]) }}</p>
    @endif
    @if ($pending)
        <p class="text-[13px] mt-2"><span class="chip-plan">{{ __('owner.pending_approval') }}</span> {{ __('website.features.pending_note') }}</p>
    @endif
    @unless ($admin)
        <a href="{{ route('dashboard.plans.index') }}" class="text-[13px] mt-2 inline-block">{{ __('website.features.see_plans') }}</a>
    @endunless
</div>

{{-- The order of the switched-on blocks on the website, top to bottom. --}}
@php $sequence = Widgets::sequence($widgets['state'], array_keys(array_filter($widgets['entitled']))); @endphp
@if (count($sequence) > 1)
    <section class="block-order mt-8" aria-labelledby="order-h">
        <h3 id="order-h" class="text-[17px] font-semibold">{{ __('website.features.order_title') }}</h3>
        <p class="hint">{{ __('website.features.order_hint') }}</p>
        <ol class="block-order__list">
            @foreach ($sequence as $key)
                <li>
                    <span>{{ __('website.w.'.$key.'.name') }}</span>
                    @foreach (['up' => '↑', 'down' => '↓'] as $dir => $arrow)
                        <form method="POST" action="{{ $r('widgets') }}" data-editor-form="widget-move">
                            @csrf @method('PUT')
                            <input type="hidden" name="widgets[{{ $key }}][move]" value="{{ $dir }}">
                            <button class="chip-btn" @disabled($dir === 'up' ? $loop->parent->first : $loop->parent->last) aria-label="{{ __('marketing.move_'.$dir, ['name' => __('website.w.'.$key.'.name')]) }}">{{ $arrow }}</button>
                        </form>
                    @endforeach
                </li>
            @endforeach
        </ol>
    </section>
@endif

@foreach (PlanCatalog::GROUPS as $group => $groupTier)
    @php
        // Legacy subscriptions can enable a group without a plan: the label follows what is really on.
        $groupFeatures = array_merge(array_column(array_filter(Widgets::ALL, fn ($w) => $w['group'] === $group), 'feature'), array_diff(Widgets::TOOLS[$group], ['polls']));
        $included = $tier >= $groupTier || collect($groupFeatures)->every(fn ($f) => $ent->isEnabled($business, $f));
        $minPlan = array_search($groupTier, PlanCatalog::PLANS, true);
    @endphp
    <section class="feature-group mt-10" aria-labelledby="fg-{{ $group }}">
        <div class="feature-group__head">
            <h3 id="fg-{{ $group }}" class="text-[17px] font-semibold">{{ __('plans.groups.'.$group) }}</h3>
            <span @class(['chip-plan', 'is-on' => $included])>{{ $included ? __('website.features.included') : __('website.features.needs', ['plan' => $planName($minPlan)]) }}</span>
        </div>

        {{-- Website blocks --}}
        @foreach (Widgets::ALL as $key => $w)
            @continue($w['group'] !== $group)
            @php
                $entitled = $widgets['entitled'][$key];
                $state = $widgets['state'][$key];
                $need = PlanCatalog::minimumPlanFor($w['feature']);
                $configureUrl = $key === 'menu' ? $r('menu.index') : ($w['configure'] && ! $admin ? route($w['configure']) : null);
                $canConfigure = $configureUrl && $entitled && ($admin || $user->hasBusinessPermission($w['permission']));
            @endphp
            <article @class(['feature-row', 'is-locked' => ! $entitled]) data-feature-row="{{ $key }}">
                <form method="POST" action="{{ $r('widgets') }}" data-editor-form="widget" data-autosubmit novalidate>
                    @csrf @method('PUT')
                    <div class="feature-row__head">
                        <div class="min-w-0">
                            <h4 class="font-medium">{{ __('website.w.'.$key.'.name') }}</h4>
                            <p class="text-[13px] text-mute mt-1">{{ __('website.w.'.$key.'.how') }}</p>
                        </div>
                        @if ($entitled)
                            <label class="switch-field">
                                <input type="hidden" name="widgets[{{ $key }}][on]" value="0">
                                <input type="checkbox" role="switch" name="widgets[{{ $key }}][on]" value="1" @checked($state['on']) data-widget-switch>
                                <span class="switch-ui" aria-hidden="true"></span>
                                <span class="sr-only">{{ __('website.features.show_on_site', ['name' => __('website.w.'.$key.'.name')]) }}</span>
                            </label>
                        @else
                            <span class="feature-row__lock">{{ __('website.features.needs', ['plan' => $planName($need)]) }}</span>
                        @endif
                    </div>
                    @if ($entitled)
                        <div class="feature-row__config">
                            <div class="field">
                                <label for="pos-{{ $key }}">{{ __('website.features.position') }}</label>
                                <select id="pos-{{ $key }}" name="widgets[{{ $key }}][position]" class="input">
                                    @foreach (Widgets::POSITIONS as $pos)<option value="{{ $pos }}" @selected($state['position'] === $pos)>{{ __('website.position.'.$pos) }}</option>@endforeach
                                </select>
                                <p class="hint">{{ __('website.features.slot_hint', ['slot' => $key]) }}</p>
                            </div>
                            <div class="feature-row__links">
                                @if ($state['on'] && ($widgets['empty'][$key] ?? false))<p class="text-[13px] text-mute">{{ __('website.empty.'.$key) }}</p>@endif
                                @if ($canConfigure)<a href="{{ $configureUrl }}" class="text-[13px]">{{ __('website.features.configure') }}</a>@endif
                                <button type="button" class="linkbtn text-[13px]" data-preview-jump="astrea-w-{{ $key }}">{{ __('website.features.show_in_preview') }}</button>
                            </div>
                        </div>
                    @elseif (! $admin)
                        <a href="{{ route('dashboard.plans.index') }}" class="text-[13px] mt-2 inline-block">{{ __('website.features.upgrade') }}</a>
                    @endif
                </form>

                {{-- Offer Slider: add the first offers right here --}}
                @if ($key === 'offers' && $entitled && ($admin || $user->hasBusinessPermission('offers.manage')))
                    <details class="feature-row__offers mt-4" @if ($offers->isEmpty()) open @endif>
                        <summary class="text-[13px] cursor-pointer">{{ $offers->isEmpty() ? __('website.features.add_first_offer') : __('website.features.offers_count', ['n' => $offers->count()]) }}</summary>
                        @if ($offers->isNotEmpty())
                            <ul class="text-[13px] mt-3 space-y-1">
                                @foreach ($offers->take(6) as $o)<li>{{ $o->label }} @if ($o->new_price !== null)· <span dir="ltr">{{ fmt_money($o->new_price, $business->currency) }}</span>@endif @unless ($o->is_active)<span class="text-mute">({{ __('website.features.offer_paused') }})</span>@endunless</li>@endforeach
                            </ul>
                        @endif
                        <form method="POST" action="{{ $r('offer') }}" enctype="multipart/form-data" data-editor-form="offer" class="mt-4" novalidate>
                            @csrf
                            <div class="grid sm:grid-cols-2 gap-x-4">
                                <x-admin.field name="name_en" uid="f_offer_name_en" :label="__('marketing.name_en')" maxlength="80" />
                                <x-admin.field name="name_ar" uid="f_offer_name_ar" :label="__('marketing.name_ar')" maxlength="80" dir="rtl" />
                                <x-admin.field name="new_price" :label="__('marketing.new_price')" type="number" step="0.01" min="0" dir="ltr" />
                                <x-admin.field name="old_price" :label="__('marketing.old_price')" type="number" step="0.01" min="0" dir="ltr" />
                            </div>
                            <div class="field">
                                <label for="offer-image">{{ __('website.features.offer_photo') }}</label>
                                <input id="offer-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="text-[12px] max-w-full">
                            </div>
                            <button type="submit" class="btn btn-quiet btn-sm">{{ __('website.features.add_offer') }}</button>
                        </form>
                    </details>
                @endif
            </article>
        @endforeach

        {{-- Tools without a block on the website --}}
        <ul class="tool-list mt-4">
            @foreach (Widgets::TOOLS[$group] as $tool)
                @php
                    $toolOn = $ent->isEnabled($business, $tool);
                    $route = $toolRoutes[$tool] ?? null;
                @endphp
                <li @class(['is-locked' => ! $toolOn])>
                    <span>{{ $featureNames[$tool]?->label ?? $tool }}</span>
                    @if ($tool === 'polls')
                        <span class="text-mute text-[12px]">{{ __('website.features.coming_later') }}</span>
                    @elseif (! $toolOn)
                        <span class="text-mute text-[12px]">{{ __('website.features.needs', ['plan' => $planName(PlanCatalog::minimumPlanFor($tool))]) }}</span>
                    @elseif ($tool === 'themes')
                        <a href="#step-2" class="text-[12px]" data-step-link="2">{{ __('website.features.configure') }}</a>
                    @elseif (! $admin && $route && $user->hasBusinessPermission($toolPerms[$tool] ?? 'page.edit'))
                        <a href="{{ route($route) }}" class="text-[12px]">{{ __('website.features.configure') }}</a>
                    @else
                        <span class="text-[12px] text-mute">{{ __('website.features.included') }}</span>
                    @endif
                </li>
            @endforeach
        </ul>

        {{-- What the plan sheet lists for this group (services like hosting are informational) --}}
        <details class="mt-4">
            <summary class="text-[13px] cursor-pointer">{{ __('website.features.group_benefits') }}</summary>
            <ul class="plan-card__list mt-3">
                @foreach (PlanCatalog::benefits()->where('group', $group) as $b)
                    <li @class(['text-mute' => ! $included])>{{ $b['text'] }}</li>
                @endforeach
            </ul>
        </details>
    </section>
@endforeach
