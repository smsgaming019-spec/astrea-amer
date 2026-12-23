@props(['a', 'action', 'csv'])
{{-- Visit report: real counts only. Used by the owner dashboard and the Super Admin. --}}
@php
    $max = max(1, collect($a['days'])->max('total'));
    $fmtDay = fn ($d) => \Carbon\Carbon::parse($d)->translatedFormat('j M');
@endphp
<form method="GET" action="{{ $action }}" class="flex flex-wrap gap-3 items-end mb-8">
    <x-admin.field name="from" :label="__('nfc.a.from')" :value="$a['from']" type="date" class="py-1.5" />
    <x-admin.field name="to" :label="__('nfc.a.to')" :value="$a['to']" type="date" class="py-1.5" />
    <button type="submit" class="btn btn-quiet">{{ __('nfc.a.apply') }}</button>
    <a href="{{ $csv }}?from={{ $a['from'] }}&to={{ $a['to'] }}" class="btn btn-quiet">{{ __('nfc.a.csv') }}</a>
</form>

@php
    $end = \Carbon\CarbonImmutable::now($a['tz'] ?? config('astrea.default_timezone'));
    $presets = ['day' => [$end, $end], 'week' => [$end->subDays(6), $end], 'month' => [$end->subDays(29), $end]];
@endphp
<nav class="flex flex-wrap gap-2 mb-6" aria-label="{{ __('nfc.a.period') }}">
    @foreach ($presets as $key => [$f, $t])
        @php $on = $a['from'] === $f->toDateString() && $a['to'] === $t->toDateString(); @endphp
        <a href="{{ $action }}?from={{ $f->toDateString() }}&to={{ $t->toDateString() }}" @class(['chip-btn', 'is-on' => $on]) @if ($on) aria-current="true" @endif>{{ __('nfc.a.preset_'.$key) }}</a>
    @endforeach
</nav>
<dl class="grid grid-cols-2 sm:grid-cols-5 border-t border-ink">
    @foreach (['total' => 'visits', 'nfc' => 'nfc', 'qr' => 'qr', 'direct' => 'direct', 'clicks' => 'clicks'] as $key => $label)
        <div class="py-4 pe-4 border-b border-rule">
            <dt class="text-[12px] text-mute">{{ __('nfc.a.'.$label) }}</dt>
            <dd class="text-[28px] font-semibold tabular-nums tracking-tight mt-1">{{ number_format($a[$key]) }}</dd>
            @php $was = $a['previous'][$key]; $diff = $a[$key] - $was; @endphp
            <dd class="text-[12px] text-mute mt-1">{{ $diff === 0 ? __('nfc.a.same') : ($was ? __($diff > 0 ? 'nfc.a.up' : 'nfc.a.down', ['n' => round(abs($diff) * 100 / $was)]) : __('nfc.a.was_zero')) }}</dd>
        </div>
    @endforeach
</dl>
<p class="hint mt-3 max-w-prose">{{ __('nfc.a.compared', ['from' => $fmtDay($a['previous']['from']), 'to' => $fmtDay($a['previous']['to'])]) }} {{ __('nfc.a.honest') }}</p>

<section class="mt-10" aria-labelledby="daily-title">
    <h2 id="daily-title" class="section-label border-b border-ink pb-2">{{ __('nfc.a.daily') }}</h2>
    @if ($a['total'] === 0)
        <x-admin.empty :title="__('nfc.a.none')" :text="__('nfc.a.none_text')" />
    @else
        <div class="bars mt-6" aria-hidden="true" style="--n: {{ count($a['days']) }}">
            @foreach ($a['days'] as $d)
                <span class="bar" style="--h: {{ round($d['total'] / $max * 100, 2) }}%" data-tip="{{ $fmtDay($d['date']) }} · {{ __('nfc.a.tip', ['total' => $d['total'], 'nfc' => $d['nfc'], 'qr' => $d['qr'], 'direct' => $d['direct']]) }}"></span>
            @endforeach
        </div>
        <div class="flex justify-between text-[11px] text-mute mt-2 tabular-nums" aria-hidden="true">
            <span>{{ $fmtDay($a['from']) }}</span><span>{{ __('nfc.a.peak', ['n' => $max]) }}</span><span>{{ $fmtDay($a['to']) }}</span>
        </div>

        <details class="mt-6">
            <summary class="text-[13px] cursor-pointer">{{ __('nfc.a.table_view') }}</summary>
            <div class="overflow-x-auto mt-3"><table class="table">
                <thead><tr><th>{{ __('nfc.a.date') }}</th><th class="num">{{ __('nfc.a.nfc') }}</th><th class="num">{{ __('nfc.a.qr') }}</th><th class="num">{{ __('nfc.a.direct') }}</th><th class="num">{{ __('nfc.a.visits') }}</th><th class="num">{{ __('nfc.a.unique') }}</th><th class="num">{{ __('nfc.a.clicks') }}</th></tr></thead>
                <tbody>
                @foreach (array_reverse($a['days']) as $d)
                    <tr><td class="tabular-nums">{{ $d['date'] }}</td><td class="num">{{ $d['nfc'] }}</td><td class="num">{{ $d['qr'] }}</td><td class="num">{{ $d['direct'] }}</td><td class="num">{{ $d['total'] }}</td><td class="num">{{ $d['unique'] }}</td><td class="num">{{ $d['clicks'] }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
            <p class="hint">{{ __('nfc.a.unique_hint') }}</p>
        </details>
    @endif
</section>

<div class="grid lg:grid-cols-2 gap-10 mt-12">
    <section aria-labelledby="links-title">
        <h2 id="links-title" class="section-label border-b border-ink pb-2">{{ __('nfc.a.top_links') }}</h2>
        @forelse ($a['links'] as $l)
            <div class="flex justify-between gap-4 py-2.5 border-b border-rule text-[14px]">
                <span class="min-w-0"><span class="block">{{ __('page.link_type.'.$l->link_type) }}</span><span class="block text-[12px] text-mute truncate" dir="ltr">{{ $l->link_url }}</span></span>
                <span class="tabular-nums font-medium">{{ $l->n }}</span>
            </div>
        @empty
            <p class="py-3 text-[14px] text-mute">{{ __('nfc.a.no_clicks') }}</p>
        @endforelse
    </section>
    <section aria-labelledby="sources-title">
        <h2 id="sources-title" class="section-label border-b border-ink pb-2">{{ __('nfc.a.by_card') }}</h2>
        @forelse ($a['sources'] as $s)
            <div class="flex justify-between gap-4 py-2.5 border-b border-rule text-[14px]">
                <span>{{ $s['kind'] === 'card' ? __('nfc.card') : __('nfc.qr_code') }} · {{ $s['name'] ?: strtoupper((string) $s['code']) ?: '—' }}</span>
                <span class="tabular-nums text-[13px]">@if($s['kind'] === 'card'){{ __('nfc.a.taps_scans', ['nfc' => $s['nfc'], 'qr' => $s['qr']]) }}@else{{ __('nfc.a.scans', ['n' => $s['qr']]) }}@endif</span>
            </div>
        @empty
            <p class="py-3 text-[14px] text-mute">{{ __('nfc.a.no_cards') }}</p>
        @endforelse
    </section>
</div>

<section class="mt-12" aria-labelledby="offers-stat-title">
    <h2 id="offers-stat-title" class="section-label border-b border-ink pb-2">{{ __('nfc.a.offers') }}</h2>
    @include('dashboard.marketing._offer-stats', ['rows' => $a['offers']])
</section>

@if ($a['feedback']['answers'])
    <section class="mt-12" aria-labelledby="fb-stat-title">
        <h2 id="fb-stat-title" class="section-label border-b border-ink pb-2">{{ __('nfc.a.feedback') }}</h2>
        <p class="py-3 text-[14px]">{{ trans_choice('nfc.a.feedback_n', $a['feedback']['answers'], ['n' => $a['feedback']['answers']]) }}@if ($a['feedback']['average'] !== null) {{ __('nfc.a.feedback_avg', ['avg' => $a['feedback']['average']]) }}@endif</p>
    </section>
@endif

@if (! empty($a['polls']))
    <section class="mt-12" aria-labelledby="votes-title">
        <h2 id="votes-title" class="section-label border-b border-ink pb-2">{{ __('polls.analytics_title') }} · {{ trans_choice('polls.votes_n', $a['votes'], ['n' => number_format($a['votes'])]) }}</h2>
        <div class="grid lg:grid-cols-2 gap-x-10">
            @foreach ($a['polls'] as $p)
                <div class="py-4 border-b border-rule">
                    <p class="font-medium text-[14px]">{{ $p['question'] }}</p>
                    <ul class="poll-results mt-3">
                        @foreach ($p['options'] as $i => $label)
                            @php $n = $p['counts'][$i] ?? 0; $pct = $p['total'] ? round($n * 100 / $p['total']) : 0; @endphp
                            <li>
                                <div class="flex justify-between gap-4 text-[13px]"><span>{{ $label }}</span><span class="tabular-nums">{{ number_format($n) }} · {{ $pct }}%</span></div>
                                <div class="poll-bar" aria-hidden="true"><span style="width: {{ $pct }}%"></span></div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>
@endif
