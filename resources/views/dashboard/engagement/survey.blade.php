<x-layouts.owner :title="__('engagement.owner.nav.survey')" :purpose="__('engagement.owner.survey_purpose')">
    @include('dashboard.engagement._nav')
    <div class="flex flex-wrap items-center gap-3 mb-8">
        <span @class(['status', 'status-on' => $survey->is_active, 'status-off' => ! $survey->is_active])>{{ $survey->is_active ? __('engagement.owner.survey_open') : __('engagement.owner.survey_closed') }}</span>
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
        <dl class="figures mb-10">
            <div><dt>{{ __('engagement.owner.answers_total') }}</dt><dd>{{ number_format($total) }}</dd></div>
            <div><dt>{{ __('engagement.owner.answers_30') }}</dt><dd>{{ number_format($last30) }}</dd></div>
            @if ($average !== null)<div><dt>{{ __('engagement.owner.average') }}</dt><dd>{{ $average }} <span class="text-[14px] text-mute font-normal">/ 5</span></dd></div>@endif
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

        <div>
            <h2 id="sv-latest" class="section-title mb-4">{{ __('engagement.owner.latest') }}</h2>
            <x-cards>
                @foreach ($latest as $resp)
                    <li class="item">
                        <p class="item__note"><bdi dir="ltr">{{ fmt_date($resp->submitted_at, true, $business->timezone) }}</bdi></p>
                        <dl class="item__facts item__facts--stack">
                            @foreach ($resp->answers as $a)
                                @php $shown = match ($a['type']) { 'choice' => \App\Models\Survey::options($a)[$a['value']] ?? '', 'rating' => $a['value'].' / 5', default => (string) $a['value'] }; @endphp
                                <div><dt>{{ \App\Models\Survey::questionText($a) }}</dt><dd><bdi>{{ $shown }}</bdi></dd></div>
                            @endforeach
                        </dl>
                    </li>
                @endforeach
            </x-cards>
            <div class="mt-4">{{ $latest->links() }}</div>
        </div>
    @endif
    <p class="hint mt-8">{{ __('engagement.owner.survey_privacy') }} {{ __('owner.retention_survey', ['n' => config('astrea.retention_months')]) }}</p>
</x-layouts.owner>
