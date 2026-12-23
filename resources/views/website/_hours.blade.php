{{-- Step 1 — weekly opening hours. Shown on the website by the "Opening hours" block (Step 3). --}}
@php $hours = \App\Support\OpeningHours::of($business); @endphp
<h3 class="section-label mt-10">{{ __('website.hours.title') }}</h3>
<p class="hint">{{ __('website.hours.hint') }}</p>
<form method="POST" action="{{ $r('hours') }}" data-editor-form="hours" class="hours-edit mt-3" novalidate>
    @csrf @method('PUT')
    <fieldset @disabled(! $canInfo) class="contents">
        @foreach (\App\Support\OpeningHours::DAYS as $day)
            @php $slot = $hours[$day] ?? null; $name = __('website.hours.day.'.$day); @endphp
            <div class="hours-edit__row">
                <input type="hidden" name="hours[{{ $day }}][open]" value="0">
                <label class="hours-edit__day"><input type="checkbox" name="hours[{{ $day }}][open]" value="1" @checked($slot)> {{ $name }}</label>
                <input type="time" name="hours[{{ $day }}][from]" value="{{ $slot[0] ?? '09:00' }}" class="input" aria-label="{{ __('website.hours.opens', ['day' => $name]) }}">
                <input type="time" name="hours[{{ $day }}][to]" value="{{ $slot[1] ?? '18:00' }}" class="input" aria-label="{{ __('website.hours.closes', ['day' => $name]) }}">
            </div>
        @endforeach
    </fieldset>
    @if ($canInfo)<button type="submit" class="btn mt-4">{{ __('website.hours.save') }}</button>@endif
</form>
