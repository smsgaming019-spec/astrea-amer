{{-- Simulated review link, survey and monthly draw. Driven by demo.js; nothing is sent anywhere. --}}
@include('site.demo._head')
<div class="ps-screen" data-screen="page">
    <p class="ps-tagline">{{ $demo['business']['tagline'] }}</p>
    <ul class="ps-links">@foreach ($demo['links'] as $l)<li><a href="#" data-noop>{{ $l }}</a></li>@endforeach</ul>
    <p class="ps-label">{{ __('engagement.public.feedback') }}</p>
    <a href="#" class="ps-card" data-act="review"><strong>{{ __('engagement.public.review_title') }}</strong><small>{{ __('engagement.public.review_text') }}</small></a>
    <a href="#" class="ps-card" data-act="survey"><strong>{{ __('engagement.public.survey_card') }}</strong><small>{{ __('engagement.public.survey_card_text') }}</small></a>
    <section class="ps-draw">
        <p class="ps-eyebrow">{{ __('engagement.public.draw_eyebrow') }}</p>
        <h3 class="ps-h">{{ __('engagement.public.draw_card') }}</h3>
        <p class="ps-meta">{{ $demo['prize'] }}</p>
        <button type="button" class="ps-cta" data-act="draw">{{ __('engagement.public.join') }}</button>
        <p class="ps-fine">{{ __('engagement.public.draw_card_fine') }}</p>
    </section>
</div>
<form class="ps-screen" data-screen="survey" data-survey hidden novalidate>
    <h3 class="ps-h">{{ __('engagement.public.survey_title') }}</h3>
    <p class="ps-meta">{{ __('engagement.public.survey_intro') }}</p>
    @foreach ($demo['questions'] as $qi => $q)
        <fieldset class="ps-q">
            <legend>{{ $q['text'] }}@if ($q['type'] !== 'rating') <small>{{ __('engagement.public.optional') }}</small>@endif</legend>
            @if ($q['type'] === 'rating')
                <div class="ps-scale" dir="ltr">@for ($v = 1; $v <= 5; $v++)<label><input type="radio" name="q{{ $qi }}" value="{{ $v }}"><span>{{ $v }}</span></label>@endfor</div>
            @elseif ($q['type'] === 'choice')
                <div class="ps-opts">@foreach ($q['options'] as $oi => $o)<label><input type="radio" name="q{{ $qi }}" value="{{ $oi }}"><span>{{ $o }}</span></label>@endforeach</div>
            @else
                <textarea name="q{{ $qi }}" rows="2" maxlength="300"></textarea>
            @endif
        </fieldset>
    @endforeach
    <p class="ps-err" data-err hidden>{{ __('engagement.public.required') }}</p>
    <button type="submit" class="ps-cta">{{ __('engagement.public.send') }}</button>
    <button type="button" class="ps-back" data-act="home">{{ __('engagement.public.back') }}</button>
</form>
<form class="ps-screen" data-screen="draw" data-draw-form hidden novalidate>
    <h3 class="ps-h">{{ __('engagement.public.draw_title') }}</h3>
    <p class="ps-meta">{{ $demo['month'] }} · {{ $demo['prize'] }}</p>
    <label class="ps-lbl">{{ __('engagement.public.name') }}<input name="name" maxlength="40" autocomplete="off"></label>
    <label class="ps-lbl">{{ __('engagement.public.phone') }}<input name="phone" type="tel" dir="ltr" maxlength="20" autocomplete="off" placeholder="+961 70 000 000"></label>
    <label class="ps-consent"><input type="checkbox" name="consent"> <span>{{ __('engagement.public.consent', ['business' => $demo['business']['name'], 'n' => config('astrea.retention_months')]) }}</span></label>
    <p class="ps-err" data-err hidden></p>
    <button type="submit" class="ps-cta">{{ __('engagement.public.join') }}</button>
    <button type="button" class="ps-back" data-act="home">{{ __('engagement.public.back') }}</button>
</form>
<div class="ps-screen" data-screen="done" hidden>
    <p class="ps-done" data-done></p>
    <button type="button" class="ps-cta" data-act="home">{{ __('engagement.public.back') }}</button>
</div>
