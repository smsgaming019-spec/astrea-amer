{{-- Monthly draw. Completely separate from reviews: no review, survey or purchase is needed or checked. --}}
<x-loyalty-layout :business="$business" :colors="$colors" :logo="$logo" :title="__('engagement.public.draw_title')" :js="false">
    <h1>{{ __('engagement.public.draw_title') }}</h1>
    <p class="who">{{ $monthLabel }}</p>
    @if ($draw->prize)<p class="prize"><span class="sr">{{ __('engagement.public.prize') }}:</span> {{ $draw->prize }}</p>@endif

    @if ($result === 'joined')
        <p class="result result--ok" role="status">{{ __('engagement.public.joined') }}</p>
    @elseif ($result)
        <p class="result" role="status">{{ __('engagement.public.result_'.$result) }}</p>
    @endif

    @if ($draw->status !== 'open')
        <p class="note">{{ __('engagement.public.closed') }}</p>
    @elseif ($result !== 'joined')
        <form method="POST" action="{{ route('engagement.draw.enter', $business->slug) }}?lang={{ app()->getLocale() }}" class="form">
            @csrf
            <input type="text" name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
            <label class="lbl" for="d-name">{{ __('engagement.public.name') }}</label>
            <input id="d-name" name="name" class="field" value="{{ old('name') }}" maxlength="80" autocomplete="given-name" required>
            @error('name')<p class="err" role="alert">{{ $message }}</p>@enderror
            <label class="lbl" for="d-phone">{{ __('engagement.public.phone') }}</label>
            <input id="d-phone" name="phone" type="tel" class="field" dir="ltr" value="{{ old('phone') }}" maxlength="24" autocomplete="tel" inputmode="tel" required>
            @error('phone')<p class="err" role="alert">{{ $message }}</p>@enderror
            <label class="consent"><input type="checkbox" name="consent" value="1" required> <span>{{ __('engagement.public.consent', ['business' => $business->label, 'n' => config('astrea.retention_months')]) }}</span></label>
            @error('consent')<p class="err" role="alert">{{ $message }}</p>@enderror
            <button class="cta" type="submit">{{ __('engagement.public.join') }}</button>
        </form>
    @endif
    <p class="fine">{{ __('engagement.public.draw_rules') }}</p>
    <div class="alt"><a href="{{ route('page.show', $business->slug) }}?lang={{ app()->getLocale() }}">{{ __('engagement.public.back') }}</a></div>
</x-loyalty-layout>
