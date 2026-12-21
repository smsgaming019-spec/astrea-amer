@php
    $name = fn ($id) => $businesses[$id]?->label ?? '—';
    $bundle = fn ($id) => $id ? ($bundleNames[$id] ?? '—') : __('admin.base_plan');
    $total = $requestsCount + $renewalsCount + $graceCount + $suspendedCount;
    $daysLeft = fn ($date) => max(0, (int) ceil(now()->diffInDays($date, false)));
@endphp
<x-layouts.admin :title="__('admin.overview')" :purpose="__('admin.overview_purpose')">
    {{-- 1. Needs attention: four real queues, each count jumps to its list below. --}}
    <section aria-labelledby="attention-h">
        <div class="flex flex-wrap items-baseline justify-between gap-3 mb-4">
            <h2 id="attention-h" class="text-[19px] font-semibold tracking-[-0.01em]">{{ __('admin.needs_attention') }}</h2>
            <p class="text-[13px] text-mute">{{ $total ? trans_choice('admin.attention_total', $total, ['n' => $total]) : __('admin.attention_none') }}</p>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-rule border border-rule rounded-[var(--radius-m)] overflow-hidden">
            @foreach ([
                ['att-requests', $requestsCount, __('admin.att_requests')],
                ['att-renewals', $renewalsCount, trans_choice('admin.att_renewals', $renewalDays, ['n' => $renewalDays])],
                ['att-grace', $graceCount, __('admin.att_grace')],
                ['att-suspended', $suspendedCount, __('admin.att_suspended')],
            ] as [$anchor, $n, $label])
                <a href="#{{ $anchor }}" class="bg-paper p-4 sm:p-5 no-underline group hover:bg-wash transition-colors">
                    <span @class(['figure block', 'text-stone' => $n === 0])>{{ $n }}</span>
                    <span class="block mt-2 text-[13px] text-mute group-hover:text-ink transition-colors">{{ $label }}</span>
                </a>
            @endforeach
        </div>

        <div class="grid xl:grid-cols-2 gap-5 mt-5">
            {{-- Pending bundle / renewal requests, oldest first. --}}
            <x-admin.queue id="att-requests" :title="__('admin.att_requests')" :count="$requestsCount" :more="route('admin.requests.index')"
                           :empty="__('admin.no_pending_requests')" :empty-text="__('admin.no_pending_requests_text')">
                @foreach ($requests as $r)
                    <li class="queue-row">
                        <div class="min-w-0">
                            <p class="font-medium truncate">{{ $name($r->business_id) }}</p>
                            <p class="text-[12.5px] text-mute">{{ $bundle($r->bundle_id) }} · {{ fmt_date($r->created_at) }}</p>
                            <p class="mt-1"><x-admin.payment-state :req="$r" /></p>
                        </div>
                        <a href="{{ route('admin.requests.show', $r) }}" class="btn btn-sm">{{ __('admin.review') }}</a>
                    </li>
                @endforeach
            </x-admin.queue>

            {{-- Subscriptions ending soon. --}}
            <x-admin.queue id="att-renewals" :title="trans_choice('admin.att_renewals', $renewalDays, ['n' => $renewalDays])" :count="$renewalsCount" :more="route('admin.subscriptions.index', ['filter' => 'expiring'])"
                           :empty="__('admin.nothing_expiring')">
                @foreach ($renewals as $s)
                    <li class="queue-row">
                        <div class="min-w-0">
                            <p class="font-medium truncate">{{ $name($s->business_id) }}</p>
                            <p class="text-[12.5px] text-mute">{{ $bundle($s->bundle_id) }} · {{ __('admin.ends_on', ['date' => fmt_date($s->expires_at)]) }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="status status-alert">{{ trans_choice('admin.days_left', $daysLeft($s->expires_at), ['n' => $daysLeft($s->expires_at)]) }}</span>
                            <a href="{{ route('admin.subscriptions.show', $s) }}" class="btn btn-quiet btn-sm">{{ __('admin.open') }}</a>
                        </div>
                    </li>
                @endforeach
            </x-admin.queue>

            {{-- Moved to plans 2026-12-20: businesses still on a retired bundle keep access until the Super Admin records a plan. --}}
            @if ($legacyCount)
            <x-admin.queue id="att-legacy" :title="__('admin.att_legacy')" :count="$legacyCount" :more="route('admin.subscriptions.index')" :empty="''">
                @foreach ($legacy as $s)
                    <li class="queue-row">
                        <div class="min-w-0">
                            <p class="font-medium truncate">{{ $name($s->business_id) }}</p>
                            <p class="text-[12.5px] text-mute">{{ __('admin.legacy_row') }}</p>
                        </div>
                        <a href="{{ route('admin.subscriptions.create', ['business' => $s->business_id]) }}" class="btn btn-quiet btn-sm">{{ __('admin.record_plan') }}</a>
                    </li>
                @endforeach
            </x-admin.queue>
            @endif

            {{-- Ended, still working during grace. --}}
            <x-admin.queue id="att-grace" :title="__('admin.att_grace')" :count="$graceCount" :more="route('admin.subscriptions.index', ['status' => 'grace'])"
                           :empty="__('admin.no_grace')">
                @foreach ($grace as $s)
                    <li class="queue-row">
                        <div class="min-w-0">
                            <p class="font-medium truncate">{{ $name($s->business_id) }}</p>
                            <p class="text-[12.5px] text-mute">{{ $bundle($s->bundle_id) }} · {{ __('admin.grace_until', ['date' => fmt_date($s->grace_ends_at)]) }}</p>
                        </div>
                        <a href="{{ route('admin.subscriptions.show', $s) }}" class="btn btn-quiet btn-sm">{{ __('admin.open') }}</a>
                    </li>
                @endforeach
            </x-admin.queue>

            {{-- Suspended businesses: page and dashboard blocked, data kept. --}}
            <x-admin.queue id="att-suspended" :title="__('admin.att_suspended')" :count="$suspendedCount" :more="route('admin.businesses.index', ['status' => 'suspended'])"
                           :empty="__('admin.no_suspended')">
                @foreach ($suspended as $b)
                    <li class="queue-row">
                        <div class="min-w-0">
                            <p class="font-medium truncate">{{ $b->label }}</p>
                            <p class="text-[12.5px] text-mute">{{ __('admin.suspension_cause.'.($b->suspension_cause ?: 'manual')) }}</p>
                        </div>
                        <a href="{{ route('admin.businesses.show', $b) }}" class="btn btn-quiet btn-sm">{{ __('admin.open') }}</a>
                    </li>
                @endforeach
            </x-admin.queue>
        </div>
    </section>

    {{-- 2. Money and history, below the work. --}}
    <div class="grid lg:grid-cols-[1fr_1.4fr] gap-5 mt-10">
        <section class="panel" aria-labelledby="money-h">
            <h2 id="money-h" class="section-label mb-3">{{ __('admin.unpaid_invoices') }}</h2>
            @forelse ($unpaid as $row)
                <p class="text-[22px] font-semibold tabular-nums">{{ fmt_money($row->total, $row->currency) }} <span class="text-mute text-[13px] font-normal">· {{ trans_choice('admin.n_invoices', $row->n, ['n' => $row->n]) }}</span></p>
            @empty
                <p class="text-[14px] text-mute">{{ __('admin.no_unpaid') }}</p>
            @endforelse
            @if ($overdue)
                <p class="mt-2 text-[13px]"><a href="{{ route('admin.invoices.index', ['filter' => 'overdue']) }}" class="text-danger">{{ trans_choice('admin.n_overdue', $overdue, ['n' => $overdue]) }}</a></p>
            @endif
            <p class="mt-4 pt-4 border-t border-rule text-[13px] text-mute"><a href="{{ route('admin.businesses.index', ['status' => 'active']) }}">{{ trans_choice('admin.n_active_businesses', $businessesActive, ['n' => $businessesActive]) }}</a></p>
        </section>

        <section class="panel" aria-labelledby="activity-h">
            <div class="flex items-baseline justify-between mb-3">
                <h2 id="activity-h" class="section-label">{{ __('admin.recent_activity') }}</h2>
                <a href="{{ route('admin.activity.index') }}" class="text-[13px]">{{ __('admin.see_all_activity') }}</a>
            </div>
            @if ($activity->isEmpty())
                <p class="text-[14px] text-mute">{{ __('admin.no_activity') }}</p>
            @else
                <ul class="text-[13px] divide-y divide-rule">
                    @foreach ($activity as $log)
                        <li class="py-2 flex justify-between gap-4"><span class="min-w-0 truncate"><span class="chip">{{ $log->action }}</span> @if($log->business_id)<span class="text-mute">· {{ $name($log->business_id) }}</span>@endif</span><span class="text-mute tabular-nums whitespace-nowrap">{{ fmt_date($log->created_at, true) }}</span></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.admin>
