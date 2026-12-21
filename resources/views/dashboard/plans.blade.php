@php
    use App\Http\Controllers\Dashboard\PlanController;
    use App\Support\PlanCatalog;
    $ar = app()->getLocale() === 'ar';
    $isOwner = auth()->user()->isOwner();
    $tier = $current?->tier ?? 0;
    $pendingPlan = $pending ? $plans->firstWhere('id', $pending->bundle_id) : null;
    $tz = $business->timezone;
@endphp
<x-layouts.owner :title="__('owner.nav_plans')" :purpose="__('owner.plans_purpose')">
    {{-- Where this business stands: plan, renewal, and any request in progress. The page watches for a decision. --}}
    <section class="plan-now panel grid md:grid-cols-[1fr_auto] gap-5 items-center mb-8" aria-labelledby="plan-now-h"
             data-plan-watch="{{ route('dashboard.plans.status') }}" data-plan-key="{{ $current?->key }}" data-request-status="{{ $history->first()?->status }}"
             data-approved-text="{{ __('owner.plan_now_active') }}" data-rejected-text="{{ __('owner.plan_request_was_rejected') }}" data-reload-text="{{ __('owner.plan_show_tools') }}">
        <div class="min-w-0">
            <p class="section-label">{{ __('owner.your_plan') }}</p>
            <h2 id="plan-now-h" class="text-[26px] font-semibold tracking-[-0.02em] mt-1">{{ $current?->label ?? __('owner.no_plan_yet') }}</h2>
            @if ($currentSub)
                <p class="text-[14px] text-mute mt-1">
                    @if ($currentSub->status === 'grace')
                        {{ __('owner.plan_in_grace', ['date' => fmt_date($currentSub->grace_ends_at, tz: $tz)]) }}
                    @elseif ($currentSub->expires_at)
                        {{ __('owner.plan_renews', ['date' => fmt_date($currentSub->expires_at, tz: $tz)]) }}
                    @else
                        {{ __('owner.plan_no_end') }}
                    @endif
                </p>
            @elseif (! $current)
                <p class="text-[14px] text-mute mt-1">{{ __('owner.no_plan_text') }}</p>
            @endif
            @if ($legacy)
                <p class="text-[13.5px] mt-3 max-w-[62ch]"><span class="status status-alert">{{ __('owner.legacy_review') }}</span> {{ __('owner.legacy_review_text') }}</p>
            @endif
        </div>
        @if ($pending)
            <div class="panel-mist max-w-sm" role="status">
                <span class="status status-alert">{{ __('owner.pending_approval') }}</span>
                <p class="text-[14px] mt-2">{{ __('owner.pending_plan_line', ['plan' => $bundleNames[$pending->bundle_id] ?? __('owner.base_plan'), 'date' => fmt_date($pending->created_at, tz: $tz)]) }}</p>
                @if ($pending->quoted_amount)
                    <p class="text-[13px] text-mute mt-1 tabular-nums">{{ fmt_money($pending->quoted_amount, $pending->quoted_currency) }} · {{ __('plans.period.'.$pending->period) }}</p>
                @endif
                <p class="hint mt-2">{{ __('owner.pending_keep_using') }}</p>
            </div>
        @endif
    </section>

    {{-- The three plans. Lower ones are included in the current plan; higher ones stay visible with an upgrade. --}}
    <h2 class="section-label mb-3">{{ __('owner.choose_plan') }}</h2>
    <div class="plan-cards grid md:grid-cols-3 gap-4 items-stretch" data-reveal-group>
        @foreach ($plans as $plan)
            @php
                $planPrices = $prices[$plan->id] ?? collect();
                $monthly = $planPrices['monthly'] ?? null;
                $yearly = $planPrices['yearly'] ?? null;
                $state = match (true) {
                    $current && $plan->id === $current->id => 'current',
                    $plan->tier < $tier => 'included',
                    $pendingPlan && $plan->id === $pendingPlan->id => 'pending',
                    default => 'locked',
                };
                $adds = PlanCatalog::benefits()->where('tier', $plan->tier)->take(4);
                $demo = PlanController::DEMOS[$plan->key] ?? null;
            @endphp
            <article @class(['plan-card', 'plan-card--'.$plan->key, 'is-current' => $state === 'current', 'is-locked' => $state === 'locked']) aria-labelledby="plan-{{ $plan->key }}">
                <x-plan-illustration :plan="$plan->key" />
                <header class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="plan-{{ $plan->key }}" class="text-[20px] font-semibold tracking-[-0.015em]">{{ $plan->label }}</h3>
                        <p class="text-[12.5px] text-mute mt-0.5">{{ trans_choice('plans.benefits_count', PlanCatalog::benefitCount($plan->key), ['count' => PlanCatalog::benefitCount($plan->key)]) }}</p>
                    </div>
                    <span @class(['status', 'status-on' => in_array($state, ['current', 'included'], true), 'status-alert' => $state === 'pending', 'status-off' => $state === 'locked'])>
                        @if ($state === 'locked')<span aria-hidden="true">🔒︎</span>@endif {{ __('owner.plan_state.'.$state) }}
                    </span>
                </header>

                <div class="mt-5">
                    @if ($monthly)
                        <p class="plan-card__price tabular-nums"><span class="text-[34px] font-semibold tracking-[-0.03em]">{{ fmt_money($monthly->amount, $monthly->currency) }}</span> <span class="text-mute text-[13px]">{{ __('plans.per_month') }}</span></p>
                    @else
                        <p class="text-[18px] font-medium">{{ __('plans.price_on_request') }}</p>
                    @endif
                    @if ($yearly)
                        <p class="text-[13px] text-mute tabular-nums mt-1">{{ __('plans.year_total', ['amount' => fmt_money($yearly->amount, $yearly->currency)]) }}</p>
                    @endif
                </div>

                <p class="text-[14px] mt-4">{{ __('plans.tagline.'.$plan->key) }}</p>
                <p class="section-label mt-5 mb-2">{{ $plan->tier === 1 ? __('owner.plan_includes') : __('owner.plan_adds', ['plan' => $plans->firstWhere('tier', $plan->tier - 1)?->label]) }}</p>
                <ul class="plan-card__list">
                    @foreach ($adds as $b)
                        <li>{{ $b['text'] }}</li>
                    @endforeach
                </ul>

                <div class="plan-card__actions mt-auto pt-6 flex flex-col gap-2">
                    @if ($state === 'current' || $state === 'included')
                        @if ($tools[array_search($plan->tier, PlanCatalog::GROUPS)] ?? null)
                            <a href="{{ $tools[array_search($plan->tier, PlanCatalog::GROUPS)] }}" class="btn btn-quiet">{{ __('owner.open_tools') }}</a>
                        @endif
                    @elseif ($state === 'pending')
                        <p class="text-[13px] text-mute">{{ __('owner.pending_keep_using') }}</p>
                    @elseif ($isOwner && ! $pending)
                        <button type="button" class="btn" data-open-dialog="req-{{ $plan->key }}" aria-haspopup="dialog">{{ $current ? __('owner.upgrade_to', ['plan' => $plan->label]) : __('owner.choose_this_plan') }}</button>
                    @elseif ($isOwner)
                        <p class="text-[13px] text-mute">{{ __('owner.one_request_at_a_time') }}</p>
                    @else
                        <p class="text-[13px] text-mute">{{ __('owner.ask_owner') }}</p>
                    @endif
                    @if ($demo)
                        <button type="button" class="btn btn-quiet" data-demo-open="{{ $demo }}" data-demo-name="{{ $plan->label }}" data-demo-tour="1" aria-haspopup="dialog">▶ {{ __('owner.live_demo') }}</button>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
    <p class="hint mt-3">{{ __('plans.no_discount_note') }} {{ __('plans.extras_note') }}</p>

    {{-- Compare all features: the exact catalog rows. Table on wide screens, one open/close group per section on phones. --}}
    <section class="mt-12" aria-labelledby="compare-h">
        <h2 id="compare-h" class="text-[20px] font-semibold tracking-[-0.015em] mb-4">{{ __('owner.compare_all') }}</h2>
        <div class="panel p-0 overflow-x-auto hidden md:block">
            <table class="table compare">
                <thead>
                    <tr><th scope="col" class="w-[55%]">{{ __('owner.feature') }}</th>
                        @foreach ($plans as $plan)<th scope="col" @class(['text-center', 'is-current' => $current?->id === $plan->id])>{{ $plan->label }}</th>@endforeach
                    </tr>
                </thead>
                @foreach (PlanCatalog::GROUPS as $group => $gTier)
                    <tbody>
                        <tr class="compare__group"><th scope="rowgroup" colspan="{{ 1 + $plans->count() }}">{{ __('plans.groups.'.$group) }}</th></tr>
                        @foreach (PlanCatalog::benefits()->where('group', $group) as $b)
                            <tr>
                                <th scope="row" class="font-normal"><span class="text-mute tabular-nums me-2">{{ str_pad($b['n'], 2, '0', STR_PAD_LEFT) }}</span>{{ $b['text'] }}</th>
                                @foreach ($plans as $plan)
                                    <td @class(['text-center', 'is-current' => $current?->id === $plan->id])>
                                        @if ($plan->tier >= $b['tier'])
                                            <span class="compare__yes" aria-hidden="true">✓</span><span class="sr-only">{{ __('owner.included_in', ['plan' => $plan->label]) }}</span>
                                        @else
                                            <span class="compare__no" aria-hidden="true">—</span><span class="sr-only">{{ __('owner.not_included_in', ['plan' => $plan->label]) }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
        <div class="md:hidden space-y-2">
            @foreach (PlanCatalog::GROUPS as $group => $gTier)
                <details class="panel p-0 compare-group" @if ($loop->first) open @endif>
                    <summary class="flex items-center justify-between gap-3 px-4 py-3 font-semibold cursor-pointer">{{ __('plans.groups.'.$group) }}
                        <span class="text-[12px] font-normal text-mute">{{ $plans->where('tier', '>=', $gTier)->pluck('label')->join(' · ') }}</span></summary>
                    <ul class="border-t border-rule">
                        @foreach (PlanCatalog::benefits()->where('group', $group) as $b)
                            <li class="px-4 py-3 border-b border-rule last:border-0 text-[14px]">
                                <span class="text-mute tabular-nums me-1">{{ str_pad($b['n'], 2, '0', STR_PAD_LEFT) }}</span>{{ $b['text'] }}
                                <span class="flex flex-wrap gap-1.5 mt-1.5">
                                    @foreach ($plans as $plan)
                                        <span @class(['chip-plan', 'is-on' => $plan->tier >= $b['tier']])>{{ $plan->tier >= $b['tier'] ? '✓' : '—' }} {{ $plan->label }}</span>
                                    @endforeach
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
        </div>
    </section>

    {{-- Requests: what was asked, and what ASTREA decided. --}}
    <section class="mt-12" aria-labelledby="req-h">
        <h2 id="req-h" class="text-[20px] font-semibold tracking-[-0.015em] mb-4">{{ __('owner.your_requests') }}</h2>
        @forelse ($history as $r)
            <div class="queue-row">
                <div class="min-w-0">
                    <p class="font-medium">{{ $bundleNames[$r->bundle_id] ?? __('owner.base_plan') }}@if($r->period) <span class="text-mute font-normal">· {{ __('plans.period.'.$r->period) }}</span>@endif</p>
                    <p class="text-[12.5px] text-mute">{{ fmt_date($r->created_at, tz: $tz) }}@if($r->quoted_amount) · {{ fmt_money($r->quoted_amount, $r->quoted_currency) }}@endif @if($r->decision_note) — {{ $r->decision_note }}@endif</p>
                </div>
                <span @class(['status', 'status-on' => $r->status === 'approved', 'status-alert' => $r->status === 'pending', 'status-off' => in_array($r->status, ['rejected', 'cancelled'], true)])>{{ __('owner.request_status.'.$r->status) }}</span>
            </div>
        @empty
            <p class="text-mute text-[14px]">{{ __('owner.no_requests') }}</p>
        @endforelse
    </section>

    {{-- One request dialog per higher plan: what it adds, what it costs, how to pay. Owner only. --}}
    @if ($isOwner && ! $pending)
        @foreach ($plans->where('tier', '>', $tier) as $plan)
            @php $planPrices = $prices[$plan->id] ?? collect(); $key = $plan->key; @endphp
            <dialog id="req-{{ $key }}" class="confirm plan-dialog" aria-labelledby="req-{{ $key }}-h" @if ($errors->any() && old('plan_key') === $key) data-open-on-load @endif>
                <form method="POST" action="{{ route('dashboard.plans.request', $plan) }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    <input type="hidden" name="plan_key" value="{{ $key }}">
                    <h2 id="req-{{ $key }}-h" class="text-[20px] font-semibold">{{ $current ? __('owner.upgrade_to', ['plan' => $plan->label]) : __('owner.choose_plan_named', ['plan' => $plan->label]) }}</h2>
                    <p class="section-label mt-4 mb-2">{{ __('owner.upgrade_adds') }}</p>
                    <ul class="plan-card__list text-[13.5px]">
                        @foreach (PlanCatalog::benefits()->filter(fn ($b) => $b['tier'] > $tier && $b['tier'] <= $plan->tier) as $b)
                            <li>{{ $b['text'] }}</li>
                        @endforeach
                    </ul>

                    <fieldset class="mt-5">
                        <legend class="section-label mb-2">{{ __('owner.billing_period') }}</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (PlanCatalog::PERIODS as $period => $months)
                                @php $p = $planPrices[$period] ?? null; @endphp
                                <label class="period-option">
                                    <input type="radio" name="period" value="{{ $period }}" @checked(old('plan_key') === $key ? old('period') === $period : $period === 'monthly')>
                                    <span class="font-medium">{{ __('plans.period.'.$period) }}</span>
                                    <span class="tabular-nums text-[13px]">{{ $p ? fmt_money($p->amount, $p->currency) : __('plans.price_on_request') }}</span>
                                </label>
                            @endforeach
                        </div>
                        @if (old('plan_key') === $key) @error('period')<p class="error">{{ $message }}</p>@enderror @endif
                        <p class="hint">{{ __('owner.amount_due_note') }}</p>
                    </fieldset>

                    <div class="panel-mist mt-4">
                        <p class="section-label mb-1">{{ __('owner.how_to_pay') }}</p>
                        <p class="text-[13.5px] whitespace-pre-line">{{ \App\Support\PaymentSettings::text() ?: __('owner.payment_instructions_missing') }}</p>
                    </div>

                    <label for="rc-{{ $key }}" class="block text-[12.5px] font-medium mb-1 mt-4">{{ $payment['receipt_required'] ? __('owner.receipt_required') : __('owner.receipt_optional') }}</label>
                    <input id="rc-{{ $key }}" name="receipt" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="input" @if($payment['receipt_required']) required @endif>
                    @if (old('plan_key') === $key) @error('receipt')<p class="error">{{ $message }}</p>@enderror @endif

                    <div class="grid grid-cols-[1fr_1.3fr] gap-2 mt-3">
                        <div>
                            <label for="amt-{{ $key }}" class="block text-[12.5px] font-medium mb-1">{{ __('owner.payment_amount_paid') }}</label>
                            <input id="amt-{{ $key }}" name="payment_amount" type="number" inputmode="decimal" min="0" step="0.01" class="input" value="{{ old('plan_key') === $key ? old('payment_amount') : '' }}">
                        </div>
                        <div>
                            <label for="ref-{{ $key }}" class="block text-[12.5px] font-medium mb-1">{{ __('owner.payment_reference') }}</label>
                            <input id="ref-{{ $key }}" name="payment_reference" type="text" maxlength="120" class="input" value="{{ old('plan_key') === $key ? old('payment_reference') : '' }}">
                        </div>
                    </div>
                    @if (old('plan_key') === $key) @error('payment_amount')<p class="error">{{ $message }}</p>@enderror @error('bundle_id')<p class="error">{{ $message }}</p>@enderror @endif
                    <label for="msg-{{ $key }}" class="block text-[12.5px] font-medium mb-1 mt-3">{{ __('owner.request_message') }}</label>
                    <textarea id="msg-{{ $key }}" name="message" rows="2" maxlength="1000" class="input">{{ old('plan_key') === $key ? old('message') : '' }}</textarea>

                    <p class="hint">{{ __('owner.request_how') }}</p>
                    <div class="flex flex-wrap justify-end gap-2 mt-4">
                        <button type="button" class="btn btn-quiet" data-close-dialog>{{ __('admin.cancel') }}</button>
                        <button type="submit" class="btn">{{ __('owner.request_activation') }}</button>
                    </div>
                </form>
            </dialog>
        @endforeach
    @endif

    <x-demo.dialog />
</x-layouts.owner>
