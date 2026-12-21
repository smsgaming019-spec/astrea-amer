{{--
    One ASTREA feature block. Same markup on the built-in page, inside uploaded designs (with the scoped
    widgets.css) and in the editor preview. In the preview an empty block shows an editor-only placeholder;
    visitors never see empty blocks. id="astrea-w-<key>" lets the editor scroll to and highlight it.
--}}
@php
    $tz = $business->timezone;
    $langQ = '?lang='.app()->getLocale();
    $offers = $w['offers'];
    $event = $w['event'];
    $eng = $w['eng'];
    $isEmpty = fn (string $k) => $w['empty'][$k] ?? false;
@endphp
<div class="astrea-w astrea-w--{{ $key }}" id="astrea-w-{{ $key }}" data-astrea-widget="{{ $key }}">
@switch($key)
    @case('event')
        @if ($event)
            @php $endsAt = $event->liveEndsAt ?? $event->ends_at; $left = max(0, (int) now()->diffInSeconds($endsAt, false)); @endphp
            <section class="event" aria-labelledby="event-title" data-ends="{{ $endsAt->toIso8601String() }}">
                <p class="event-type">{{ __('marketing.type.'.$event->type) }}</p>
                <h2 id="event-title">{{ $event->label }}</h2>
                @if ($event->banner)<p class="event-text">{{ $event->banner }}</p>@endif
                @if ($event->items->isNotEmpty())
                    <ul class="event-items">
                        @foreach ($event->items as $item)
                            <li><span class="event-value"><bdi>{{ $item->value ?: __('marketing.kind.'.$item->kind) }}</bdi></span> {{ $item->description ?: $item->offer?->label }}</li>
                        @endforeach
                    </ul>
                @endif
                <p class="countdown">{{ __('marketing.public.ends_in') }} <span data-countdown data-days-label="{{ __('marketing.public.days_short') }}" dir="ltr">{{ \App\Support\Countdown::format($left, __('marketing.public.days_short')) }}</span></p>
            </section>
        @elseif ($preview && $isEmpty('event'))
            <p class="editor-empty" role="note">{{ __('website.empty.event') }}</p>
        @endif
        @break

    @case('offers')
        @if ($offers->isNotEmpty())
            <section class="offers" aria-roledescription="{{ __('marketing.public.carousel') }}" aria-labelledby="offers-title">
                <h2 id="offers-title" class="offers-title">{{ __('marketing.public.offers') }}</h2>
                <div class="offers-track" data-slider tabindex="0">
                    @foreach ($offers as $i => $offer)
                        <article @class(['offer', 'offer-text' => ! $offer->media]) aria-roledescription="{{ __('marketing.public.slide') }}" aria-label="{{ $i + 1 }} / {{ $offers->count() }}">
                            @if ($offer->media)
                                <img src="{{ route('media.show', $offer->media->uuid) }}" alt="{{ $offer->label }}" width="{{ $offer->media->width }}" height="{{ $offer->media->height }}" loading="lazy" decoding="async">
                            @endif
                            <h3>{{ $offer->label }}</h3>
                            @if ($offer->new_price !== null)
                                <p class="price">
                                    @if ($offer->old_price !== null)<s><span class="sr">{{ __('marketing.public.was') }}</span> {{ fmt_money($offer->old_price, $offer->currency) }}</s>@endif
                                    <strong>@if ($offer->old_price !== null)<span class="sr">{{ __('marketing.public.now') }}</span> @endif{{ fmt_money($offer->new_price, $offer->currency) }}</strong>
                                </p>
                            @endif
                            @if ($offer->link_url)<a class="offer-link" href="{{ $preview ? $offer->link_url : route('track.offer', $offer->id) }}" target="_blank" rel="noopener">{{ __('marketing.public.see_menu') }}</a>@endif
                            @if ($offer->ends_at)<p class="until">{{ __('marketing.public.until', ['date' => fmt_date($offer->ends_at, true, $tz)]) }}</p>@endif
                        </article>
                    @endforeach
                </div>
                @if ($offers->count() > 1)
                    <div class="dots" role="group" aria-label="{{ __('marketing.public.choose_slide') }}">
                        @foreach ($offers as $i => $offer)<button type="button" data-dot="{{ $i }}" aria-label="{{ $i + 1 }} / {{ $offers->count() }}" @if($i === 0) aria-current="true" @endif></button>@endforeach
                    </div>
                @endif
            </section>
        @elseif ($preview && $isEmpty('offers'))
            <p class="editor-empty" role="note">{{ __('website.empty.offers') }}</p>
        @endif
        @break

    @case('review')
    @case('survey')
    @case('feedback')
        @php
            $showReview = in_array($key, ['review', 'feedback'], true) && $eng['review'];
            $showSurvey = in_array($key, ['survey', 'feedback'], true) && $eng['survey'];
        @endphp
        @if ($showReview || $showSurvey)
            <section class="feedback" aria-labelledby="fb-title-{{ $key }}">
                <h2 id="fb-title-{{ $key }}" class="offers-title">{{ __('engagement.public.feedback') }}</h2>
                @if ($showReview)
                    <a class="card-link" href="{{ $preview ? '#' : route('engagement.review', $business->slug) }}" target="_blank" rel="noopener noreferrer nofollow">
                        <span><strong>{{ __('engagement.public.review_title') }}</strong><small>{{ __('engagement.public.review_text') }}</small></span>
                    </a>
                @endif
                @if ($showSurvey)
                    <a class="card-link" href="{{ $preview ? '#' : route('engagement.survey', $business->slug).$langQ }}" @if(! empty($injected)) target="_blank" rel="noopener" @endif>
                        <span><strong>{{ __('engagement.public.survey_card') }}</strong><small>{{ __('engagement.public.survey_card_text') }}</small></span>
                    </a>
                @endif
            </section>
        @endif
        @if ($preview && ! $showReview && $isEmpty('review') && $key !== 'survey')
            <p class="editor-empty" role="note">{{ __('website.empty.review') }}</p>
        @endif
        @if ($preview && ! $showSurvey && $isEmpty('survey') && $key !== 'review')
            <p class="editor-empty" role="note">{{ __('website.empty.survey') }}</p>
        @endif
        @break

    @case('poll')
        @if ($w['poll'] ?? null)
            <section class="feedback" aria-labelledby="poll-title">
                <h2 id="poll-title" class="offers-title">{{ __('polls.public.eyebrow') }}</h2>
                <a class="card-link" href="{{ $preview ? '#' : route('engagement.poll', $business->slug).$langQ }}" @if(! empty($injected)) target="_blank" rel="noopener" @endif>
                    <span><strong>{{ $w['poll']->label }}</strong><small>{{ __('polls.public.card_text') }}</small></span>
                </a>
            </section>
        @elseif ($preview && $isEmpty('poll'))
            <p class="editor-empty" role="note">{{ __('website.empty.poll') }}</p>
        @endif
        @break

    @case('draw')
        @if ($eng['draw'])
            <section class="draw-card" aria-labelledby="draw-title">
                <p class="event-type">{{ __('engagement.public.draw_eyebrow') }}</p>
                <h2 id="draw-title">{{ __('engagement.public.draw_card') }}</h2>
                @if ($eng['prize'])<p class="event-text">{{ $eng['prize'] }}</p>@endif
                <a class="draw-cta" href="{{ $preview ? '#' : route('engagement.draw', $business->slug).$langQ }}" @if(! empty($injected)) target="_blank" rel="noopener" @endif>{{ __('engagement.public.join') }}</a>
                <p class="draw-fine">{{ __('engagement.public.draw_card_fine') }}</p>
            </section>
        @elseif ($preview && $isEmpty('draw'))
            <p class="editor-empty" role="note">{{ __('website.empty.draw') }}</p>
        @endif
        @break
@endswitch
</div>
