{{-- Satisfaction survey. Answers go to the business only; nothing is rewarded and nothing is sent to Google. --}}
<x-loyalty-layout :business="$business" :colors="$colors" :logo="$logo" :title="__('engagement.public.survey_title')" :js="false">
    <h1>{{ __('engagement.public.survey_title') }}</h1>
    @if ($done)
        <p class="result result--ok" role="status">{{ $done === 'already' ? __('engagement.public.survey_already') : __('engagement.public.survey_thanks') }}</p>
        <a class="cta" href="{{ route('page.show', $business->slug) }}?lang={{ app()->getLocale() }}">{{ __('engagement.public.back') }}</a>
    @else
        <p class="hint">{{ __('engagement.public.survey_intro') }}</p>
        <form method="POST" action="{{ route('engagement.survey.submit', $business->slug) }}?lang={{ app()->getLocale() }}" class="form survey">
            @csrf
            <input type="text" name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
            @error('answers')<p class="err" role="alert">{{ $message }}</p>@enderror
            @foreach ($survey->questions as $q)
                @php $name = 'answers['.$q['id'].']'; $old = old('answers.'.$q['id']); $err = 'answers.'.$q['id']; @endphp
                <fieldset class="q">
                    <legend class="lbl">{{ \App\Models\Survey::questionText($q) }}@if (! $q['required']) <span class="opt">{{ __('engagement.public.optional') }}</span>@endif</legend>
                    @if ($q['type'] === 'rating')
                        <div class="scale" dir="ltr">
                            @for ($v = 1; $v <= 5; $v++)
                                <label><input type="radio" name="{{ $name }}" value="{{ $v }}" @checked((string) $old === (string) $v) @required($q['required'])><span>{{ $v }}</span></label>
                            @endfor
                        </div>
                        <p class="scale-ends" dir="ltr"><span dir="auto">{{ __('engagement.public.scale_low') }}</span><span dir="auto">{{ __('engagement.public.scale_high') }}</span></p>
                    @elseif ($q['type'] === 'choice')
                        <div class="choices">
                            @foreach (\App\Models\Survey::options($q) as $i => $opt)
                                <label class="choice"><input type="radio" name="{{ $name }}" value="{{ $i }}" @checked((string) $old === (string) $i) @required($q['required'])><span>{{ $opt }}</span></label>
                            @endforeach
                        </div>
                    @else
                        <textarea name="{{ $name }}" rows="3" maxlength="500" class="field" @required($q['required'])>{{ $old }}</textarea>
                    @endif
                    @error($err)<p class="err" role="alert">{{ $message }}</p>@enderror
                </fieldset>
            @endforeach
            <button class="cta" type="submit">{{ __('engagement.public.send') }}</button>
        </form>
        <p class="fine">{{ __('engagement.public.survey_private') }}</p>
    @endif
</x-loyalty-layout>
