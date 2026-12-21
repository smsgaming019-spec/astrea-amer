@php
    $s = $version->settings ?? [];
    $ar = app()->getLocale() === 'ar';
    // Base settings + live overlays (offers, event, campaign theme) and the website's feature blocks
    // (switched on per website, placed top / middle / bottom). Nothing here changes the saved page.
    $w = $embedUrl ? null : app(\App\Services\Website\SiteRenderer::class)->widgets($business, $s, (bool) $preview, $previewCampaign ?? null);
    $look = $w['look'] ?? ['colors' => ($s['colors'] ?? []) + \App\Services\PageService::DEFAULT_COLORS, 'font' => 'sans', 'links' => 'line'];
    $c = $look['colors'];
    $needsJs = $w && (($w['visible']['offers'] && $w['offers']->isNotEmpty()) || ($w['visible']['event'] && $w['event']));
    $blocks = fn (string $pos) => $w ? \App\Support\Widgets::at($pos, $w['state'], $w['visible']) : [];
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
    @vite($needsJs ? ['resources/css/page.css', 'resources/js/page.js'] : ['resources/css/page.css'])
    <style>:root { --bg: {{ $c['background'] }}; --fg: {{ $c['text'] }}; --ac: {{ $c['accent'] }}; }</style>
</head>
<body class="font-{{ $look['font'] }} links-{{ $look['links'] }}">
@if ($preview)<div class="preview-flag" role="status">{{ isset($previewCampaign) ? __('marketing.public.campaign_preview_flag', ['name' => $previewCampaign->name]) : __('page.public.preview_flag') }}</div>@endif

@if ($embedUrl)
    {{-- Custom HTML runs only in this sandbox: no same-origin access, so it cannot read the platform or other businesses. --}}
    <iframe class="sandbox" src="{{ $embedUrl }}" title="{{ $headline }}" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer"></iframe>
    @if ($preview)<script>/* Editor preview: pass #astrea-w-<key> on to the design so the new block is scrolled to and highlighted. */ (function(){var f=document.querySelector('iframe.sandbox');if(f&&/^#astrea-w-[a-z]+$/.test(location.hash)){f.src=f.src.split('#')[0]+location.hash;}})();</script>@endif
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

        @foreach ($blocks('top') as $key)@include('public._widget', ['key' => $key, 'w' => $w])@endforeach

        @if ($links->isNotEmpty())
            <ul class="links">
                @foreach ($links as $i => $link)
                    <li style="--i: {{ $i }}"><a href="{{ $preview ? $link->url : route('track.link', $link->id) }}" target="_blank" rel="noopener noreferrer nofollow">@include('public._icon', ['icon' => $link->icon ?: $link->type])<span class="link-label">{{ $link->label() }}</span></a></li>
                @endforeach
            </ul>
        @else
            <p class="empty">{{ __('page.public.no_links') }}</p>
        @endif

        @foreach ($blocks('middle') as $key)@include('public._widget', ['key' => $key, 'w' => $w])@endforeach
        @foreach ($blocks('bottom') as $key)@include('public._widget', ['key' => $key, 'w' => $w])@endforeach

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
