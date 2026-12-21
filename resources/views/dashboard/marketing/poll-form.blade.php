{{-- Owner · one poll: question, options, optional closing time, open/close, and its private results. --}}
@php
    $tz = $business->timezone; $M = \App\Services\Marketing\MarketingService::class;
    $state = $poll->exists ? $poll->state() : 'draft';
    $rows = array_values(old('options', $poll->options ?? []));
    while (count($rows) < \App\Models\Poll::MAX_OPTIONS) { $rows[] = ['en' => '', 'ar' => '']; }
@endphp
<x-layouts.owner :title="$poll->exists ? $poll->label : __('polls.new')" :purpose="__('polls.form_purpose')">
    @include('dashboard.marketing._nav')

    @if ($poll->exists)
        <div class="flex flex-wrap items-center gap-3 mb-8">
            @include('dashboard.marketing._state', ['state' => ['open' => 'live', 'closed' => 'completed', 'draft' => 'draft'][$state]])
            @if ($state !== 'open')
                <x-admin.action :action="route('dashboard.marketing.polls.action', [$poll, 'open'])" :label="$state === 'draft' ? __('polls.open') : __('polls.reopen')" :confirm="__('polls.open_confirm')" />
            @else
                <x-admin.action :action="route('dashboard.marketing.polls.action', [$poll, 'close'])" :label="__('polls.close')" :confirm="__('polls.close_confirm')" />
            @endif
        </div>

        {{-- Private results: real votes only. --}}
        <section class="mb-12 max-w-2xl" aria-labelledby="results-h">
            <h2 id="results-h" class="section-label border-b border-ink pb-2">{{ __('polls.results') }} · {{ trans_choice('polls.votes_n', $results['total'], ['n' => number_format($results['total'])]) }}</h2>
            @if ($results['total'] === 0)
                <p class="text-[14px] text-mute mt-4">{{ __('polls.no_votes') }}</p>
            @else
                <ul class="poll-results mt-4">
                    @foreach ($poll->optionLabels() as $i => $label)
                        @php $n = $results['counts'][$i] ?? 0; $pct = round($n * 100 / $results['total']); @endphp
                        <li>
                            <div class="flex justify-between gap-4 text-[14px]"><span>{{ $label }}</span><span class="tabular-nums">{{ number_format($n) }} · {{ $pct }}%</span></div>
                            <div class="poll-bar" aria-hidden="true"><span style="width: {{ $pct }}%"></span></div>
                        </li>
                    @endforeach
                </ul>
            @endif
            <p class="hint mt-3">{{ __('polls.private_note') }}</p>
        </section>
    @endif

    <form method="POST" action="{{ $poll->exists ? route('dashboard.marketing.polls.update', $poll) : route('dashboard.marketing.polls.store') }}" class="max-w-2xl" novalidate>
        @csrf @if ($poll->exists) @method('PUT') @endif
        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="question_en" :label="__('polls.question_en')" :value="$poll->question_en" maxlength="160" :hint="__('polls.question_hint')" />
            <x-admin.field name="question_ar" :label="__('polls.question_ar')" :value="$poll->question_ar" maxlength="160" dir="rtl" />
        </div>
        <fieldset class="mt-6">
            <legend class="section-label border-b border-ink pb-2 w-full">{{ __('polls.options') }}</legend>
            <p class="hint">{{ $hasVotes ? __('polls.options_locked') : __('polls.options_hint', ['min' => \App\Models\Poll::MIN_OPTIONS, 'max' => \App\Models\Poll::MAX_OPTIONS]) }}</p>
            @error('options')<p class="error">{{ $message }}</p>@enderror
            @foreach ($rows as $i => $o)
                <div class="grid grid-cols-[1.5rem_1fr_1fr] gap-3 items-center mt-3">
                    <span class="text-[13px] text-mute tabular-nums">{{ $i + 1 }}</span>
                    <input name="options[{{ $i }}][en]" value="{{ $o['en'] ?? '' }}" maxlength="60" class="input" aria-label="{{ __('polls.option_en', ['n' => $i + 1]) }}" placeholder="{{ __('polls.option_en', ['n' => $i + 1]) }}">
                    <input name="options[{{ $i }}][ar]" value="{{ $o['ar'] ?? '' }}" maxlength="60" class="input" dir="rtl" aria-label="{{ __('polls.option_ar', ['n' => $i + 1]) }}" placeholder="{{ __('polls.option_ar', ['n' => $i + 1]) }}">
                </div>
            @endforeach
        </fieldset>
        <div class="max-w-xs">
            <x-admin.field name="closes_at" type="datetime-local" :label="__('polls.closes_at')" :value="$M::toLocal($poll->closes_at, $tz)" :hint="__('polls.closes_at_hint', ['tz' => $tz])" />
        </div>
        <div class="flex flex-wrap gap-3 mt-8"><button type="submit" class="btn">{{ __('marketing.save') }}</button><a href="{{ route('dashboard.marketing.polls') }}" class="btn btn-quiet">{{ __('marketing.back') }}</a></div>
    </form>

    @if ($poll->exists)
        <div class="mt-12 pt-6 border-t border-rule">
            <x-admin.action :action="route('dashboard.marketing.polls.destroy', $poll)" method="DELETE" :label="__('polls.delete')" :confirm="__('polls.delete_confirm')" danger />
        </div>
    @endif
</x-layouts.owner>
