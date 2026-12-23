<x-layouts.owner :title="__('engagement.owner.nav.survey')" :purpose="__('engagement.owner.survey_purpose')">
    @include('dashboard.engagement._nav')
    <div class="flex flex-wrap items-center gap-3 mb-8">
        <span @class(['section-label border px-2 py-1', 'border-ink' => $survey->is_active, 'border-rule text-mute' => ! $survey->is_active])>{{ $survey->is_active ? __('engagement.owner.survey_open') : __('engagement.owner.survey_closed') }}</span>
        @if ($survey->is_active)<a href="{{ route('engagement.survey', $business->slug) }}" target="_blank" rel="noopener" class="btn btn-quiet">{{ __('engagement.owner.open_survey') }}</a>@endif
        @if ($canEdit)<a href="{{ route('dashboard.engagement.survey.edit') }}" class="btn">{{ __('engagement.owner.edit_questions') }}</a>@endif
    </div>

    <form method="GET" class="flex flex-wrap gap-3 items-end mb-8">
        <x-admin.field name="from" :label="__('nfc.a.from')" :value="$from" type="date" />
        <x-admin.field name="to" :label="__('nfc.a.to')" :value="$to" type="date" />
        <button type="submit" class="btn btn-quiet">{{ __('nfc.a.apply') }}</button>
        @if ($from || $to)<a href="{{ route('dashboard.engagement.survey') }}" class="btn btn-quiet">{{ __('engagement.owner.all_dates') }}</a>@endif
    </form>

    @if ($total === 0)
        <x-admin.empty :title="__('engagement.owner.no_answers')" :text="__('engagement.owner.no_answers_text')" />
    @else
        <dl class="grid grid-cols-2 sm:grid-cols-3 gap-6 mb-10 max-w-3xl">
            <div><dt class="section-label">{{ __('engagement.owner.answers_total') }}</dt><dd class="text-[28px] font-semibold tabular-nums mt-1">{{ number_format($total) }}</dd></div>
            <div><dt class="section-label">{{ __('engagement.owner.answers_30') }}</dt><dd class="text-[28px] font-semibold tabular-nums mt-1">{{ number_format($last30) }}</dd></div>
            @if ($average !== null)<div><dt class="section-label">{{ __('engagement.owner.average') }}</dt><dd class="text-[28px] font-semibold tabular-nums mt-1">{{ $average }} <span class="text-[14px] text-mute font-normal">/ 5</span></dd></div>@endif
        </dl>

        @if ($rated)
            <section class="mb-10 max-w-xl" aria-labelledby="sv-dist">
                <h2 id="sv-dist" class="section-label mb-3">{{ __('engagement.owner.distribution', ['n' => $rated]) }}</h2>
                <table class="table"><tbody>
                    @for ($r = 5; $r >= 1; $r--)
                        @php $n = (int) ($ratings[$r] ?? 0); $pct = $rated ? round($n * 100 / $rated) : 0; @endphp
                        <tr><th scope="row" class="w-10 num">{{ $r }}</th>
                            <td><span class="block h-2 bg-ink" style="width: {{ max($pct, $n ? 2 : 0) }}%" aria-hidden="true"></span></td>
                            <td class="w-24 num text-end">{{ $n }} · {{ $pct }}%</td></tr>
                    @endfor
                </tbody></table>
            </section>
        @endif

        @foreach ($survey->questions as $q)
            @if ($q['type'] === 'choice' && isset($choices[$q['id']]))
                @php $sum = array_sum($choices[$q['id']]); $opts = \App\Models\Survey::options($q); @endphp
                <section class="mb-10 max-w-xl">
                    <h2 class="section-label mb-3">{{ \App\Models\Survey::questionText($q) }}</h2>
                    <table class="table"><tbody>
                        @foreach ($choices[$q['id']] as $i => $n)
                            <tr><th scope="row" class="font-normal">{{ $opts[$i] ?? '' }}</th><td class="w-24 num text-end">{{ $n }} · {{ $sum ? round($n * 100 / $sum) : 0 }}%</td></tr>
                        @endforeach
                    </tbody></table>
                </section>
            @endif
        @endforeach

        <section aria-labelledby="sv-latest">
            <h2 id="sv-latest" class="section-label mb-3">{{ __('engagement.owner.latest') }}</h2>
            <ul class="border-t border-rule">
                @foreach ($latest as $resp)
                    <li class="py-4 border-b border-rule text-[14px]">
                        <p class="text-[12px] text-mute">{{ fmt_date($resp->submitted_at, true, $business->timezone) }}</p>
                        <dl class="mt-1 grid gap-1">
                            @foreach ($resp->answers as $a)
                                <div class="flex flex-wrap gap-x-2"><dt class="text-mute">{{ \App\Models\Survey::questionText($a) }}</dt>
                                    @php $shown = match ($a['type']) { 'choice' => \App\Models\Survey::options($a)[$a['value']] ?? '', 'rating' => $a['value'].' / 5', default => (string) $a['value'] }; @endphp
                                    <dd class="font-medium">{{ $shown }}</dd></div>
                            @endforeach
                        </dl>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $latest->links() }}</div>
        </section>
    @endif
    <p class="hint mt-8">{{ __('engagement.owner.survey_privacy') }} {{ __('owner.retention_survey', ['n' => config('astrea.retention_months')]) }}</p>
</x-layouts.owner>
