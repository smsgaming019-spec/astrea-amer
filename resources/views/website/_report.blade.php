{{-- What the upload check found in the uploaded design, in plain words. Nothing here is guessed. --}}
@php
    $widgetState = \App\Support\Widgets::state($draft->settings ?? []);
    $slots = $report['slots'] ?? [];
    $problems = ($report['missing'] ?? []) || ($report['root_relative'] ?? []) || ($report['skipped'] ?? []) || ($report['forms'] ?? 0);
@endphp
<section class="editor-report mt-8" aria-labelledby="report-h">
    <h3 id="report-h" class="section-label">{{ __('website.report.title') }}</h3>
    <p class="text-[14px] mt-2">{{ __('website.report.summary', ['n' => $report['files'] ?? 1, 'size' => number_format(($report['bytes'] ?? 0) / 1024, 0).' KB']) }}</p>

    <ul class="report-list mt-3">
        @if ($report['autofill'] ?? [])
            <li class="is-ok">{{ __('website.report.autofilled', ['items' => collect($report['autofill'])->map(fn ($k) => __('website.report.filled.'.$k))->implode(app()->getLocale() === 'ar' ? '، ' : ', ')]) }}</li>
        @endif
        @if (! $problems)
            <li class="is-ok">{{ __('website.report.all_found') }}</li>
        @endif
        @if ($report['missing'] ?? [])
            <li class="is-warn">
                {{ __('website.report.missing', ['n' => count($report['missing'])]) }}
                <span class="report-files" dir="ltr">{{ implode(', ', array_slice($report['missing'], 0, 12)) }}@if (count($report['missing']) > 12) …@endif</span>
                @if (($report['kind'] ?? '') === 'html')<span class="block text-mute">{{ __('website.report.use_zip') }}</span>@endif
            </li>
        @endif
        @if ($report['root_relative'] ?? [])
            <li class="is-warn">{{ __('website.report.root_relative') }} <span class="report-files" dir="ltr">{{ implode(', ', array_slice($report['root_relative'], 0, 8)) }}</span></li>
        @endif
        @foreach ($report['skipped'] ?? [] as $skip)
            <li class="is-warn">{{ __('website.report.skipped_'.$skip['reason'], ['file' => $skip['file']]) }}</li>
        @endforeach
        @if ($report['forms'] ?? 0)
            <li class="is-warn">{{ __('website.report.forms', ['n' => $report['forms']]) }}</li>
        @endif
        @if ($report['external'] ?? [])
            <li class="is-info">{{ __('website.report.external') }} <span class="report-files" dir="ltr">{{ implode(', ', array_slice($report['external'], 0, 10)) }}</span></li>
        @endif
        <li class="is-info">
            @if ($slots){{ __('website.report.slots', ['list' => implode(', ', $slots)]) }}@else{{ __('website.report.no_slots') }}@endif
        </li>
        @foreach ($report['duplicate_slots'] ?? [] as $dup)
            <li class="is-warn">{{ __('website.report.duplicate_slot', ['slot' => $dup]) }}</li>
        @endforeach
    </ul>

    {{-- Placement check, run again after every new upload --}}
    @php $on = array_filter($widgetState, fn ($w) => $w['on']); @endphp
    @if ($on)
        <h4 class="text-[13px] font-medium mt-5">{{ __('website.report.placement') }}</h4>
        <ul class="report-list mt-2">
            @foreach ($on as $key => $w)
                @php $hasSlot = in_array($key, $slots, true) || (in_array($key, ['review', 'survey'], true) && in_array('feedback', $slots, true)); @endphp
                <li @class(['is-ok' => $hasSlot, 'is-info' => ! $hasSlot])>
                    {{ __('website.w.'.$key.'.name') }}:
                    {{ $hasSlot ? __('website.report.in_slot', ['slot' => $key]) : __('website.report.fallback', ['position' => __('website.position.'.$w['position'])]) }}
                </li>
            @endforeach
        </ul>
    @endif

    <details class="mt-4">
        <summary class="text-[13px] cursor-pointer">{{ __('website.report.how_slots') }}</summary>
        <div class="text-[13px] text-mute mt-2 space-y-2">
            <p>{{ __('website.report.how_slots_text') }}</p>
            <pre class="report-code" dir="ltr"><code>&lt;div data-astrea-slot="offers"&gt;&lt;/div&gt;
&lt;a data-astrea-link="menu"&gt;Menu&lt;/a&gt;</code></pre>
            <p>{{ __('website.report.slot_names', ['list' => implode(', ', array_merge(array_keys(\App\Support\Widgets::ALL), ['feedback']))]) }}</p>
        </div>
    </details>
</section>
