@php
    $s = $version->settings ?? [];
    $ar = app()->getLocale() === 'ar';
    // Base settings + live overlays (offers, event, campaign theme). Nothing here changes the saved page.
    $composed = $embedUrl ? null : app(\App\Services\Marketing\PageComposer::class)->compose($business, $s, $previewCampaign ?? null);
    $look = $composed['look'] ?? ['colors' => ($s['colors'] ?? []) + \App\Services\PageService::DEFAULT_COLORS, 'font' => 'sans', 'links' => 'line'];
    $c = $look['colors'];
    $offers = $composed['offers'] ?? collect();
    $event = $composed['event'] ?? null;
    // Bundle Three cards (review link, survey, monthly draw). The draw card is kept apart from the review card.
    $eng = $embedUrl ? null : app(\App\Services\Engagement\EngagementService::class)->publicCards($business);
    $langQ = '?lang='.app()->getLocale();
    $tz = $business->timezone;
    $pick = fn ($en, $arv) => $ar ? (filled($arv) ? $arv : $en) : (filled($en) ? $en : $arv);
    $headline = $pick($s['headline_en'] ?? null, $s['headline_ar'] ?? null) ?: $business->label;
    $intro = $pick($s['intro_en'] ?? null, $s['intro_ar'] ?? null);
    $links = $version->links->where('is_visible', true)->values();
    $other = $ar ? 'en' : 'ar';
    $mapsLink = $links->firstWhere('type', 'maps');
    $phone = preg_replace('/[^0-9+]/', '', (string) $business->contact_phone);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $headline }}</title>
    @if ($preview)<meta name="robots" content="noindex">@endif
    @if ($intro)<meta name="description" content="{{ \Illuminate\Support\Str::limit($intro, 155) }}">@endif
    <meta name="theme-color" content="{{ $c['background'] }}">
    <link rel="icon" href="{{ !empty($s['logo']) ? route('media.show', $s['logo']) : asset('favicon.ico') }}">
    @vite($offers->isNotEmpty() || $event ? ['resources/css/page.css', 'resources/js/page.js'] : ['resources/css/page.css'])
    <style>:root { --bg: {{ $c['background'] }}; --fg: {{ $c['text'] }}; --ac: {{ $c['accent'] }}; }</style>
</head>
<body class="font-{{ $look['font'] }} links-{{ $look['links'] }}">
@if ($preview)<div class="preview-flag" role="status">{{ isset($previewCampaign) ? __('marketing.public.campaign_preview_flag', ['name' => $previewCampaign->name]) : __('page.public.preview_flag') }}</div>@endif

@if ($embedUrl)
    {{-- Custom HTML runs only in this sandbox: no same-origin access, so it cannot read the platform or other businesses. --}}
    <iframe class="sandbox" src="{{ $embedUrl }}" title="{{ $headline }}" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer"></iframe>
@else
    <nav class="top" aria-label="{{ __('page.public.language') }}">
        <a href="{{ $preview ? '?lang='.$other : route('page.show', ['slug' => $business->slug, 'lang' => $other]) }}" hreflang="{{ $other }}" lang="{{ $other }}">{{ $other === 'ar' ? 'العربية' : 'English' }}</a>
    </nav>

    @if (!empty($s['background_image']))
        <div class="cover" style="background-image: url('{{ route('media.show', $s['background_image']) }}')" role="img" aria-label=""></div>
    @endif

    <main class="wrap">
        @if (!empty($s['logo']))
            <div class="logo"><img src="{{ route('media.show', $s['logo']) }}" alt="{{ $business->label }}" width="96" height="96"></div>
        @endif

        <h1 @if(empty($s['logo'])) style="margin-top: 2.5rem" @endif>{{ $headline }}</h1>
        @if ($intro)<p class="intro">{{ $intro }}</p>@endif
        <div class="rule" aria-hidden="true"></div>

        @if ($event)
            @php $left = max(0, (int) now()->diffInSeconds($event->ends_at, false)); @endphp
            <section class="event" aria-labelledby="event-title" data-ends="{{ $event->ends_at->toIso8601String() }}">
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
        @endif

        @if ($links->isNotEmpty())
            <ul class="links">
                @foreach ($links as $i => $link)
                    <li style="--i: {{ $i }}"><a href="{{ $preview ? $link->url : route('track.link', $link->id) }}" target="_blank" rel="noopener noreferrer nofollow">{{ $link->label() }}</a></li>
                @endforeach
            </ul>
        @else
            <p class="empty">{{ __('page.public.no_links') }}</p>
        @endif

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
        @endif

        @if ($eng && ($eng['review'] || $eng['survey']))
            <section class="feedback" aria-labelledby="fb-title">
                <h2 id="fb-title" class="offers-title">{{ __('engagement.public.feedback') }}</h2>
                @if ($eng['review'])
                    <a class="card-link" href="{{ $preview ? '#' : route('engagement.review', $business->slug) }}" target="_blank" rel="noopener noreferrer nofollow">
                        <span><strong>{{ __('engagement.public.review_title') }}</strong><small>{{ __('engagement.public.review_text') }}</small></span>
                    </a>
                @endif
                @if ($eng['survey'])
                    <a class="card-link" href="{{ route('engagement.survey', $business->slug).$langQ }}">
                        <span><strong>{{ __('engagement.public.survey_card') }}</strong><small>{{ __('engagement.public.survey_card_text') }}</small></span>
                    </a>
                @endif
            </section>
        @endif

        @if ($eng && $eng['draw'])
            <section class="draw-card" aria-labelledby="draw-title">
                <p class="event-type">{{ __('engagement.public.draw_eyebrow') }}</p>
                <h2 id="draw-title">{{ __('engagement.public.draw_card') }}</h2>
                @if ($eng['prize'])<p class="event-text">{{ $eng['prize'] }}</p>@endif
                <a class="draw-cta" href="{{ route('engagement.draw', $business->slug).$langQ }}">{{ __('engagement.public.join') }}</a>
                <p class="draw-fine">{{ __('engagement.public.draw_card_fine') }}</p>
            </section>
        @endif

        @if (($s['show_contact'] ?? true) && ($phone || $business->contact_email || $business->address))
            <div class="contact">
                @if ($phone)<a href="tel:{{ $phone }}" dir="ltr">{{ $business->contact_phone }}</a>@endif
                @if ($business->contact_email)<a href="mailto:{{ $business->contact_email }}">{{ $business->contact_email }}</a>@endif
                @if ($business->address)
                    @if ($mapsLink)<a href="{{ $mapsLink->url }}" target="_blank" rel="noopener noreferrer nofollow">{{ $business->address }}</a>@else<span>{{ $business->address }}</span>@endif
                @endif
            </div>
        @endif

        <p class="foot">{{ __('page.public.powered') }}</p>
    </main>
@endif
</body>
</html>
