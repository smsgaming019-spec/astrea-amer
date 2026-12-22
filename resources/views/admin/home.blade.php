{{--
    Super Admin Overview (unified brief part 5). Five sections in order of importance:
    1 key numbers · 2 action required · 3 trends · 4 businesses · 5 recent activity.
    Real records only; every number opens its filtered list.
--}}
@php
    $name = fn ($id) => $names[$id]?->label ?? '—';
    $money = fn (array $byCurrency) => $byCurrency ? collect($byCurrency)->map(fn ($v, $c) => fmt_money($v, $c))->join(' · ') : null;
    $daysLeft = fn ($date) => max(0, (int) ceil(now()->diffInDays($date, false)));
    $pct = fn (?float $c) => $c === null ? __('overview.no_compare') : ($c > 0 ? '+' : '').number_format($c, 1).'%';
    $fmtBucket = fn ($d) => $an['monthly'] ? $d->translatedFormat('M Y') : $d->translatedFormat('j M');
    $actionTotal = $act['requests']->count() + $act['expiring']->count() + $act['expired']->count() + $act['overdue']->count() + $act['unread'];
    $here = fn (array $q = [], string $anchor = '') => route('admin.home', array_filter(array_merge(request()->only(['range', 'from', 'to', 'q', 'status', 'plan', 'tab']), $q), fn ($v) => $v !== null && $v !== '')).$anchor;
@endphp
<x-layouts.admin :title="__('admin.overview')" :purpose="__('overview.purpose')" theme="night">

    {{-- 1. Key numbers --}}
    <section aria-labelledby="kpi-h">
        <h2 id="kpi-h" class="sr-only">{{ __('overview.kpi_title') }}</h2>
        <div class="kpis" data-reveal-group>
            <a class="kpi" href="{{ route('admin.businesses.index') }}">
                <span class="kpi-label">{{ __('overview.businesses') }}</span>
                <span class="figure">{{ number_format($kpi['businesses']) }}</span>
                <span class="kpi-sub">{{ __('overview.active_inactive', ['active' => $kpi['active'], 'inactive' => $kpi['inactive']]) }}</span>
                <span class="kpi-why">{{ __('overview.why.businesses') }}</span>
            </a>
            <a class="kpi" href="{{ route('admin.websites.index', ['status' => 'live']) }}">
                <span class="kpi-label">{{ __('overview.websites') }}</span>
                <span class="figure">{{ number_format($kpi['websites']) }}</span>
                <span class="kpi-why">{{ __('overview.why.websites', ['n' => $kpi['businesses']]) }}</span>
            </a>
            <a class="kpi" href="{{ route('admin.invoices.index', ['status' => 'paid']) }}">
                <span class="kpi-label">{{ __('overview.revenue_month') }}</span>
                <span class="figure figure--money">{{ $money($kpi['revenue_month']) ?? __('overview.no_revenue') }}</span>
                <span class="kpi-sub">{{ __('overview.revenue_year') }}: {{ $money($kpi['revenue_year']) ?? '—' }}</span>
                <span class="kpi-why">{{ __('overview.why.revenue') }}</span>
            </a>
            <a class="kpi" href="{{ route('admin.subscriptions.index', ['status' => 'active']) }}">
                <span class="kpi-label">{{ __('overview.subscriptions') }}</span>
                <span class="figure">{{ number_format($kpi['subscriptions']) }}</span>
                <span class="kpi-sub">{{ collect($an['plans'])->filter(fn ($p) => $p['key'] !== 'none')->map(fn ($p) => $p['label'].' '.$p['n'])->join(' · ') }}</span>
                <span class="kpi-why">{{ __('overview.why.subscriptions') }}</span>
            </a>
            <a class="kpi" href="#trends">
                <span class="kpi-label">{{ __('overview.taps_scans') }}</span>
                <span class="figure">{{ number_format($kpi['nfc']) }} <span class="text-stone">·</span> {{ number_format($kpi['qr']) }}</span>
                <span class="kpi-sub">{{ __('overview.taps_scans_hint') }}</span>
                <span class="kpi-why">{{ __('overview.why.taps') }}</span>
            </a>
        </div>
    </section>

    {{-- 2. Action required --}}
    <section class="mt-10" aria-labelledby="action-h">
        <div class="flex flex-wrap items-baseline justify-between gap-3 mb-4">
            <div><h2 id="action-h" class="section-title">{{ __('overview.action_title') }}</h2><p class="section-why">{{ __('overview.why.action') }}</p></div>
            <p class="text-[13px] text-mute">{{ $actionTotal ? trans_choice('admin.attention_total', $actionTotal, ['n' => $actionTotal]) : __('overview.action_none') }}</p>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-px bg-rule border border-rule rounded-[var(--radius-m)] overflow-hidden" data-reveal-group>
            @foreach ([
                [route('admin.requests.index', ['status' => 'pending']), $act['requests']->count(), __('overview.act_requests')],
                [route('admin.subscriptions.index', ['filter' => 'expiring']), $act['expiring']->count(), __('overview.act_expiring', ['n' => \App\Services\Admin\OverviewService::EXPIRING_DAYS])],
                [route('admin.subscriptions.index', ['status' => 'expired']), $act['expired']->count(), __('overview.act_expired', ['n' => \App\Services\Admin\OverviewService::EXPIRED_LOOKBACK_DAYS])],
                [route('admin.invoices.index', ['filter' => 'overdue']), $act['overdue']->count(), __('overview.act_overdue')],
                [route('admin.notifications.index'), $act['unread'], __('overview.act_notifications')],
            ] as [$href, $n, $label])
                <a href="{{ $href }}" class="lift bg-paper p-4 sm:p-5 no-underline group hover:bg-wash">
                    <span @class(['figure block', 'text-stone' => $n === 0, 'text-danger' => $n > 0 && $loop->index === 3])>{{ $n }}</span>
                    <span class="block mt-2 text-[13px] text-mute group-hover:text-ink transition-colors">{{ $label }}</span>
                </a>
            @endforeach
        </div>

        <div class="grid xl:grid-cols-2 gap-5 mt-5">
            <x-admin.queue id="att-requests" :title="__('admin.att_requests')" :count="$act['requests']->count()" :more="route('admin.requests.index')"
                           :empty="__('admin.no_pending_requests')" :empty-text="__('admin.no_pending_requests_text')">
                @foreach ($act['requests']->take(6) as $r)
                    <li class="queue-row">
                        <div class="min-w-0">
                            <p class="font-medium truncate">{{ $name($r->business_id) }}</p>
                            <p class="text-[12.5px] text-mute">{{ $r->bundle_id ? (\App\Models\Bundle::find($r->bundle_id)?->label ?? '—') : __('admin.base_plan') }} · {{ fmt_date($r->created_at) }}</p>
                            <p class="mt-1"><x-admin.payment-state :req="$r" /></p>
                        </div>
                        <a href="{{ route('admin.requests.show', $r) }}" class="btn btn-sm">{{ __('admin.review') }}</a>
                    </li>
                @endforeach
            </x-admin.queue>

            @if ($act['expiring']->isNotEmpty())
            <x-admin.queue id="att-renewals" :title="__('overview.act_expiring', ['n' => \App\Services\Admin\OverviewService::EXPIRING_DAYS])" :count="$act['expiring']->count()" :more="route('admin.subscriptions.index', ['filter' => 'expiring'])"
                           :empty="__('admin.nothing_expiring')">
                @foreach ($act['expiring']->take(6) as $s)
                    <li class="queue-row">
                        <div class="min-w-0">
                            <p class="font-medium truncate">{{ $name($s->business_id) }}</p>
                            <p class="text-[12.5px] text-mute">{{ $s->bundle?->label ?? __('admin.base_plan') }} · {{ __('admin.ends_on', ['date' => fmt_date($s->expires_at)]) }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="status status-alert">{{ trans_choice('admin.days_left', $daysLeft($s->expires_at), ['n' => $daysLeft($s->expires_at)]) }}</span>
                            <a href="{{ route('admin.subscriptions.show', $s) }}" class="btn btn-quiet btn-sm">{{ __('admin.open') }}</a>
                        </div>
                    </li>
                @endforeach
            </x-admin.queue>
            @endif

            @if ($act['expired']->isNotEmpty())
                <x-admin.queue id="att-expired" :title="__('overview.act_expired', ['n' => \App\Services\Admin\OverviewService::EXPIRED_LOOKBACK_DAYS])" :count="$act['expired']->count()" :more="route('admin.subscriptions.index', ['status' => 'expired'])" :empty="''">
                    @foreach ($act['expired']->take(6) as $s)
                        <li class="queue-row">
                            <div class="min-w-0">
                                <p class="font-medium truncate">{{ $name($s->business_id) }}</p>
                                <p class="text-[12.5px] text-mute">{{ $s->bundle?->label ?? __('admin.base_plan') }} · {{ __('overview.expired_on', ['date' => fmt_date($s->expires_at)]) }}</p>
                            </div>
                            <a href="{{ route('admin.subscriptions.create', ['business' => $s->business_id]) }}" class="btn btn-quiet btn-sm">{{ __('overview.renew') }}</a>
                        </li>
                    @endforeach
                </x-admin.queue>
            @endif

            @if ($act['overdue']->isNotEmpty())
                <x-admin.queue id="att-overdue" :title="__('overview.act_overdue')" :count="$act['overdue']->count()" :more="route('admin.invoices.index', ['filter' => 'overdue'])" :empty="''">
                    @foreach ($act['overdue']->take(6) as $i)
                        <li class="queue-row">
                            <div class="min-w-0">
                                <p class="font-medium truncate">{{ $name($i->business_id) }} · <span class="tabular-nums">{{ $i->number }}</span></p>
                                <p class="text-[12.5px] text-danger">{{ fmt_money($i->total, $i->currency) }} · {{ __('overview.due_on', ['date' => fmt_date($i->due_date)]) }}</p>
                            </div>
                            <a href="{{ route('admin.invoices.show', $i) }}" class="btn btn-quiet btn-sm">{{ __('admin.open') }}</a>
                        </li>
                    @endforeach
                </x-admin.queue>
            @endif

            @if ($act['legacy']->isNotEmpty())
                <x-admin.queue id="att-legacy" :title="__('admin.att_legacy')" :count="$act['legacy']->count()" :more="route('admin.subscriptions.index')" :empty="''">
                    @foreach ($act['legacy']->take(6) as $s)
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

            @if ($act['grace']->isNotEmpty())
            <x-admin.queue id="att-grace" :title="__('admin.att_grace')" :count="$act['grace']->count()" :more="route('admin.subscriptions.index', ['status' => 'grace'])" :empty="__('admin.no_grace')">
                @foreach ($act['grace']->take(6) as $s)
                    <li class="queue-row">
                        <div class="min-w-0">
                            <p class="font-medium truncate">{{ $name($s->business_id) }}</p>
                            <p class="text-[12.5px] text-mute">{{ $s->bundle?->label ?? __('admin.base_plan') }} · {{ __('admin.grace_until', ['date' => fmt_date($s->grace_ends_at)]) }}</p>
                        </div>
                        <a href="{{ route('admin.subscriptions.show', $s) }}" class="btn btn-quiet btn-sm">{{ __('admin.open') }}</a>
                    </li>
                @endforeach
            </x-admin.queue>
            @endif

            @if ($act['suspended']->isNotEmpty())
            <x-admin.queue id="att-suspended" :title="__('admin.att_suspended')" :count="$act['suspended']->count()" :more="route('admin.businesses.index', ['status' => 'suspended'])" :empty="__('admin.no_suspended')">
                @foreach ($act['suspended']->take(6) as $b)
                    <li class="queue-row">
                        <div class="min-w-0">
                            <p class="font-medium truncate">{{ $b->label }}</p>
                            <p class="text-[12.5px] text-mute">{{ __('admin.suspension_cause.'.($b->suspension_cause ?: 'manual')) }}</p>
                        </div>
                        <a href="{{ route('admin.businesses.show', $b) }}" class="btn btn-quiet btn-sm">{{ __('admin.open') }}</a>
                    </li>
                @endforeach
            </x-admin.queue>
            @endif

            @if ($act['unread'] > 0)
            <x-admin.queue id="att-notifications" :title="__('overview.act_notifications')" :count="$act['unread']" :more="route('admin.notifications.index')" :empty="__('overview.no_notifications')">
                @foreach ($act['notifications'] as $n)
                    <li class="queue-row">
                        <div class="min-w-0 text-[13.5px]">@include('admin.notifications._text', ['n' => $n])<span class="block text-[12px] text-mute">{{ fmt_date($n->created_at, true) }}</span></div>
                    </li>
                @endforeach
            </x-admin.queue>
            @endif
        </div>
    </section>

    {{-- 3. Trends --}}
    <section id="trends" class="mt-12 scroll-mt-24" aria-labelledby="trends-h">
        <div class="flex flex-wrap items-end justify-between gap-4 mb-5">
            <div>
                <h2 id="trends-h" class="section-title">{{ __('overview.analytics_title') }}</h2>
                <p class="section-why">{{ __('overview.why.trends') }}</p>
                <p class="text-[13px] text-mute mt-1"><bdi>{{ fmt_date($an['from']) }}</bdi> – <bdi>{{ fmt_date($an['to']) }}</bdi>@if (collect($an['totals'])->contains(fn ($t) => $t['change'] !== null)) · {!! __('overview.compared', ['from' => '<bdi>'.e(fmt_date($an['prev_from'])).'</bdi>', 'to' => '<bdi>'.e(fmt_date($an['prev_to'])).'</bdi>']) !!}@endif</p>
            </div>
            <form method="GET" action="{{ route('admin.home') }}#trends" class="flex flex-wrap items-end gap-2">
                <div class="seg" role="group" aria-label="{{ __('overview.period') }}">
                    @foreach (\App\Http\Controllers\Admin\HomeController::RANGES as $r)
                        <a href="{{ $here(['range' => $r, 'from' => null, 'to' => null], '#trends') }}" @class(['seg-item', 'is-on' => $range === $r]) @if($range === $r) aria-current="true" @endif>{{ __('overview.range.'.$r) }}</a>
                    @endforeach
                </div>
                <label class="text-[12px] text-mute">{{ __('overview.from') }}<input type="date" name="from" value="{{ $range === 'custom' ? $an['from']->toDateString() : '' }}" class="input input-sm block"></label>
                <label class="text-[12px] text-mute">{{ __('overview.to') }}<input type="date" name="to" value="{{ $range === 'custom' ? $an['to']->toDateString() : '' }}" class="input input-sm block"></label>
                @foreach (['q', 'status', 'plan', 'tab'] as $keep)@if (request($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif @endforeach
                <button type="submit" class="btn btn-quiet btn-sm">{{ __('overview.apply') }}</button>
            </form>
        </div>
        @error('to')<p class="error mb-3">{{ $message }}</p>@enderror

        {{-- Period totals with change against the previous period of the same length. --}}
        <dl class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-rule border border-rule rounded-[var(--radius-m)] overflow-hidden mb-6">
            @foreach ([
                ['revenue', __('overview.revenue', ['currency' => $an['currency']]), route('admin.invoices.index', ['status' => 'paid']), fn ($v) => fmt_money($v, $an['currency'])],
                ['businesses', __('overview.new_businesses'), route('admin.businesses.index'), fn ($v) => number_format($v)],
                ['nfc', __('overview.nfc'), route('admin.websites.index'), fn ($v) => number_format($v)],
                ['qr', __('overview.qr'), route('admin.websites.index'), fn ($v) => number_format($v)],
            ] as [$k, $label, $href, $f])
                @php $t = $an['totals'][$k]; @endphp
                <a href="{{ $href }}" class="lift bg-paper p-4 no-underline hover:bg-wash">
                    <dt class="text-[12px] text-mute">{{ $label }}</dt>
                    <dd class="text-[22px] font-semibold tabular-nums mt-1">{{ $f($t['now']) }}</dd>
                    <dd @class(['text-[12px] tabular-nums mt-0.5', 'text-ok' => ($t['change'] ?? 0) > 0, 'text-danger' => ($t['change'] ?? 0) < 0, 'text-mute' => ! $t['change']])>{{ $pct($t['change']) }}</dd>
                </a>
            @endforeach
        </dl>
        @if ($an['other_currencies']->isNotEmpty())
            <p class="hint -mt-3 mb-5">{{ __('overview.other_currencies', ['list' => $an['other_currencies']->map(fn ($v, $c) => fmt_money($v, $c))->join(' · ')]) }}</p>
        @endif

        @php
            $b = $an['buckets'];
            $maxRev = max(1, max(array_column($b, 'revenue') ?: [0]));
            $maxBiz = max(1, max(array_column($b, 'businesses') ?: [0]));
            $maxVis = max(1, max(array_merge(array_column($b, 'nfc'), array_column($b, 'qr')) ?: [0]));
        @endphp
        <div class="grid lg:grid-cols-2 gap-5" data-reveal-group>
            @foreach ([['revenue', __('overview.revenue', ['currency' => $an['currency']]), $maxRev], ['businesses', __('overview.new_businesses'), $maxBiz]] as [$k, $label, $max])
                <figure class="panel chart" aria-labelledby="ch-{{ $k }}">
                    <figcaption id="ch-{{ $k }}" class="section-label mb-4">{{ $label }}</figcaption>
                    @if ($an['totals'][$k]['now'] == 0)
                        <p class="text-[14px] text-mute py-10 text-center">{{ __('overview.empty_chart') }}</p>
                    @else
                        <div class="bars bars--grow" aria-hidden="true" style="--n: {{ count($b) }}">
                            @foreach ($b as $row)
                                <span class="bar" style="--h: {{ round($row[$k] / $max * 100, 2) }}%" data-tip="{{ $fmtBucket($row['label']) }} · {{ $k === 'revenue' ? fmt_money($row[$k], $an['currency']) : $row[$k] }}"></span>
                            @endforeach
                        </div>
                        <div class="flex justify-between text-[11px] text-mute mt-2 tabular-nums" aria-hidden="true"><span>{{ $fmtBucket($b[0]['label']) }}</span><span>{{ $fmtBucket(end($b)['label']) }}</span></div>
                    @endif
                    <details class="mt-4">
                        <summary class="text-[12.5px] cursor-pointer">{{ __('overview.table_view') }}</summary>
                        <table class="table mt-2"><thead><tr><th>{{ __('overview.period') }}</th><th class="num">{{ $label }}</th></tr></thead>
                            <tbody>@foreach (array_reverse($b) as $row)<tr><td>{{ $fmtBucket($row['label']) }}</td><td class="num">{{ $k === 'revenue' ? fmt_money($row[$k], $an['currency']) : $row[$k] }}</td></tr>@endforeach</tbody></table>
                    </details>
                </figure>
            @endforeach

            {{-- NFC vs QR: two series, ink and champagne gold, with a legend and a table view. --}}
            <figure class="panel chart" aria-labelledby="ch-sources">
                <div class="flex flex-wrap items-baseline justify-between gap-3 mb-4">
                    <figcaption id="ch-sources" class="section-label">{{ __('overview.nfc_vs_qr') }}</figcaption>
                    <p class="legend text-[12px]"><span class="key key--nfc"></span>{{ __('overview.nfc') }} <span class="key key--qr ms-3"></span>{{ __('overview.qr') }}</p>
                </div>
                @if ($an['totals']['nfc']['now'] + $an['totals']['qr']['now'] === 0)
                    <p class="text-[14px] text-mute py-10 text-center">{{ __('overview.empty_chart') }}</p>
                @else
                    <div class="bars bars--pairs bars--grow" aria-hidden="true" style="--n: {{ count($b) }}">
                        @foreach ($b as $row)
                            <span class="pair"><span class="bar" style="--h: {{ round($row['nfc'] / $maxVis * 100, 2) }}%" data-tip="{{ $fmtBucket($row['label']) }} · {{ __('overview.nfc') }} {{ $row['nfc'] }}"></span><span class="bar bar--qr" style="--h: {{ round($row['qr'] / $maxVis * 100, 2) }}%" data-tip="{{ $fmtBucket($row['label']) }} · {{ __('overview.qr') }} {{ $row['qr'] }}"></span></span>
                        @endforeach
                    </div>
                    <div class="flex justify-between text-[11px] text-mute mt-2 tabular-nums" aria-hidden="true"><span>{{ $fmtBucket($b[0]['label']) }}</span><span>{{ $fmtBucket(end($b)['label']) }}</span></div>
                @endif
                <details class="mt-4">
                    <summary class="text-[12.5px] cursor-pointer">{{ __('overview.table_view') }}</summary>
                    <table class="table mt-2"><thead><tr><th>{{ __('overview.period') }}</th><th class="num">{{ __('overview.nfc') }}</th><th class="num">{{ __('overview.qr') }}</th></tr></thead>
                        <tbody>@foreach (array_reverse($b) as $row)<tr><td>{{ $fmtBucket($row['label']) }}</td><td class="num">{{ $row['nfc'] }}</td><td class="num">{{ $row['qr'] }}</td></tr>@endforeach</tbody></table>
                </details>
            </figure>

            {{-- Plan mix today: one horizontal bar per plan, each opens the filtered business table. --}}
            @php $planMax = max(1, max(array_column($an['plans'], 'n'))); $planTotal = array_sum(array_column($an['plans'], 'n')); @endphp
            <figure class="panel chart" aria-labelledby="ch-plans">
                <figcaption id="ch-plans" class="section-label mb-4">{{ __('overview.plan_mix') }}</figcaption>
                <ul class="hbars">
                    @foreach ($an['plans'] as $p)
                        <li>
                            <a href="{{ $here(['plan' => $p['key'], 'bpage' => null], '#businesses') }}" class="hbar-row no-underline">
                                <span class="hbar-label">{{ $p['label'] ?? __('overview.no_plan') }}</span>
                                <span class="hbar-track"><span @class(['hbar', 'hbar--none' => $p['key'] === 'none']) style="--w: {{ round($p['n'] / $planMax * 100, 2) }}%"></span></span>
                                <span class="hbar-value tabular-nums">{{ $p['n'] }} <span class="text-mute">· {{ $planTotal ? round($p['n'] * 100 / $planTotal) : 0 }}%</span></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </figure>
        </div>
        <p class="hint mt-4 max-w-prose">{{ __('overview.honest') }}</p>
    </section>

    {{-- 4. Businesses --}}
    <section id="businesses" class="mt-12 scroll-mt-24" aria-labelledby="biz-h">
        <div class="flex flex-wrap items-end justify-between gap-4 mb-4">
            <div><h2 id="biz-h" class="section-title">{{ __('overview.biz_title') }}</h2><p class="section-why">{{ __('overview.why.biz') }}</p></div>
            <form method="GET" action="{{ route('admin.home') }}#businesses" class="flex flex-wrap items-end gap-2" role="search">
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('overview.search') }}" aria-label="{{ __('overview.search') }}" class="input input-sm w-64">
                <select name="status" class="input input-sm" aria-label="{{ __('overview.all_statuses') }}">
                    <option value="">{{ __('overview.all_statuses') }}</option>
                    @foreach (['active', 'suspended', 'archived'] as $s)<option value="{{ $s }}" @selected($filters['status'] === $s)>{{ __('admin.status.'.$s) }}</option>@endforeach
                </select>
                <select name="plan" class="input input-sm" aria-label="{{ __('overview.all_plans') }}">
                    <option value="">{{ __('overview.all_plans') }}</option>
                    @foreach ($plans as $p)<option value="{{ $p->key }}" @selected($filters['plan'] === $p->key)>{{ $p->label }}</option>@endforeach
                    <option value="none" @selected($filters['plan'] === 'none')>{{ __('overview.no_plan') }}</option>
                </select>
                @foreach (['range', 'from', 'to', 'tab'] as $keep)@if (request($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif @endforeach
                <button type="submit" class="btn btn-quiet btn-sm">{{ __('overview.filter') }}</button>
                @if ($filters['q'] || $filters['status'] || $filters['plan'])<a href="{{ $here(['q' => null, 'status' => null, 'plan' => null], '#businesses') }}" class="text-[13px]">{{ __('overview.clear') }}</a>@endif
            </form>
        </div>
        @if ($rows->isEmpty())
            <x-admin.empty :title="__('overview.no_results')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>{{ __('overview.col_business') }}</th><th>{{ __('overview.col_plan') }}</th><th>{{ __('overview.col_payment') }}</th><th>{{ __('overview.col_ends') }}</th><th class="text-end">{{ __('overview.col_actions') }}</th></tr></thead>
                <tbody>
                @foreach ($rows as $r)
                    @php $bz = $r['business']; @endphp
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                @if ($r['logo'])
                                    <img src="{{ route('media.show', $r['logo']) }}" alt="" width="32" height="32" class="biz-logo" loading="lazy">
                                @else
                                    <span class="biz-logo biz-logo--empty" aria-hidden="true">{{ mb_strtoupper(mb_substr($bz->label, 0, 1)) }}</span>
                                @endif
                                <span class="min-w-0">
                                    <a href="{{ route('admin.businesses.show', $bz) }}" class="font-medium">{{ $bz->label }}</a>
                                    <span class="block text-[12px] text-mute truncate">{{ $r['owner']?->email ?? __('overview.no_owner') }}@if ($bz->status->value !== 'active') · <span class="text-danger">{{ __('admin.status.'.$bz->status->value) }}</span>@endif</span>
                                </span>
                            </div>
                        </td>
                        <td>@if ($r['plan'])<span class="chip-plan is-on">{{ $r['plan']->label }}</span>@if ($r['subscription']?->status === 'grace') <span class="text-[12px] text-mute">· {{ __('overview.in_grace') }}</span>@endif @else<span class="text-mute text-[13px]">{{ __('overview.no_plan') }}</span>@endif</td>
                        <td><span @class(['status', 'status-on' => $r['payment'] === 'paid', 'status-alert' => $r['payment'] === 'unpaid', 'status-danger' => $r['payment'] === 'overdue'])>{{ __('overview.payment.'.$r['payment']) }}</span></td>
                        <td class="tabular-nums text-[13px]">
                            @if ($r['ends'])
                                {{ fmt_date($r['ends']) }}
                                <span @class(['block text-[12px]', 'text-danger' => $r['days_left'] <= 7, 'text-mute' => $r['days_left'] > 7])>{{ $r['days_left'] >= 0 ? trans_choice('overview.days_left', $r['days_left'], ['n' => $r['days_left']]) : trans_choice('overview.days_over', -$r['days_left'], ['n' => -$r['days_left']]) }}</span>
                            @else
                                <span class="text-mute">—</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex flex-wrap justify-end gap-2">
                                <a href="{{ route('admin.businesses.show', $bz) }}" class="btn btn-quiet btn-sm">{{ __('overview.open') }}</a>
                                <a href="{{ route('admin.websites.edit', $bz->id) }}" class="btn btn-quiet btn-sm">{{ __('overview.edit_website') }}</a>
                                <a href="{{ route('admin.subscriptions.create', ['business' => $bz->id]) }}" class="btn btn-quiet btn-sm">{{ __('overview.record_plan') }}</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="flex flex-wrap items-center justify-between gap-3 mt-4">
                {{ $rows->fragment('businesses')->links() }}
                <a href="{{ route('admin.businesses.index') }}" class="text-[13px]">{{ __('overview.all_businesses') }} <span class="arrow" aria-hidden="true">→</span></a>
            </div>
        @endif
    </section>

    {{-- 5. Recent activity --}}
    <section id="activity" class="mt-12 scroll-mt-24" aria-labelledby="activity-h">
        <div class="flex flex-wrap items-baseline justify-between gap-3 mb-3">
            <div><h2 id="activity-h" class="section-title">{{ __('overview.activity_title') }}</h2><p class="section-why">{{ __('overview.why.activity') }}</p></div>
            <a href="{{ route('admin.activity.index') }}" class="text-[13px]">{{ __('overview.full_history') }} <span class="arrow" aria-hidden="true">→</span></a>
        </div>
        <nav class="mb-3 border-b border-rule overflow-x-auto" aria-label="{{ __('overview.activity_title') }}">
            <ul class="flex gap-5 text-[13px] whitespace-nowrap">
                @foreach (array_keys(\App\Services\Admin\OverviewService::ACTIVITY) as $t)
                    <li><a href="{{ $here(['tab' => $t], '#activity') }}" @class(['block py-2 no-underline border-b-2 -mb-px', 'border-ink font-semibold' => $tab === $t, 'border-transparent text-mute hover:text-ink' => $tab !== $t]) @if($tab === $t) aria-current="page" @endif>{{ __('overview.tab.'.$t) }}</a></li>
                @endforeach
            </ul>
        </nav>
        @if ($activity->isEmpty())
            <p class="text-[14px] text-mute py-3">{{ __('overview.no_activity') }}</p>
        @else
            <ul class="text-[13px] divide-y divide-rule">
                @foreach ($activity as $log)
                    <li class="py-2.5 flex justify-between gap-4">
                        <span class="min-w-0 truncate"><span class="font-medium">{{ __('overview.act')[$log->action] ?? $log->action }}</span>@if ($log->business_id) <a href="{{ route('admin.activity.index', ['business' => $log->business_id]) }}" class="text-mute">· {{ $name($log->business_id) }}</a>@endif</span>
                        <span class="text-mute tabular-nums whitespace-nowrap">{{ fmt_date($log->created_at, true) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.admin>
