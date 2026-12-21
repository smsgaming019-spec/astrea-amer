{{-- Customer poll. One vote per phone. The totals stay private to the business; nothing is rewarded. --}}
<x-loyalty-layout :business="$business" :colors="$colors" :logo="$logo" :title="__('polls.public.title')" :js="false">
    <h1>{{ $poll && ! $done ? $poll->label : __('polls.public.title') }}</h1>
    @if ($done)
        <p class="result result--ok" role="status">{{ $done === 'already' ? __('polls.public.already') : __('polls.public.thanks') }}</p>
        <a class="cta" href="{{ route('page.show', $business->slug) }}?lang={{ app()->getLocale() }}">{{ __('engagement.public.back') }}</a>
    @elseif (! $poll)
        <p class="hint">{{ __('polls.public.none') }}</p>
        <a class="cta" href="{{ route('page.show', $business->slug) }}?lang={{ app()->getLocale() }}">{{ __('engagement.public.back') }}</a>
    @else
        <form method="POST" action="{{ route('engagement.poll.vote', $business->slug) }}?lang={{ app()->getLocale() }}" class="form survey">
            @csrf
            <input type="hidden" name="poll" value="{{ $poll->id }}">
            <input type="text" name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
            <fieldset class="q">
                <legend class="lbl">{{ __('polls.public.pick') }}</legend>
                <div class="choices">
                    @foreach ($poll->optionLabels() as $i => $opt)
                        <label class="choice"><input type="radio" name="option" value="{{ $i }}" @checked((string) old('option') === (string) $i) required><span>{{ $opt }}</span></label>
                    @endforeach
                </div>
                @error('option')<p class="err" role="alert">{{ $message }}</p>@enderror
            </fieldset>
            <button class="cta" type="submit">{{ __('polls.public.vote') }}</button>
        </form>
        <p class="fine">{{ __('polls.public.private') }}</p>
    @endif
</x-loyalty-layout>
