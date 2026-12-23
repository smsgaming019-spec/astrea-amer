{{--
    The standard loyalty card. $days: visit number => text shown when its stamp is pressed (customer page only).
    data-astrea marks are the same ones an uploaded HTML card uses, so the downloaded file works after an upload.
--}}
@props(['design', 'business', 'n' => 0, 'logo' => null, 'logoSrc' => null, 'days' => null, 'new' => false])
@php
    $max = \App\Models\LoyaltyCustomer::VISITS_PER_REWARD;
    $title = \App\Support\CardDesign::title($design, $business);
    $src = $logoSrc ?? ($logo ? route('media.show', $logo) : null);
    $tag = $days === null ? 'div' : 'button';
@endphp
<div {{ $attributes->class(['lc', 'lc--round' => $design['shape'] === 'round', 'lc--frame' => $design['frame']]) }} style="{{ \App\Support\CardDesign::style($design) }}">
    <div class="lc-in">
        <div class="lc-top">
            <img class="lc-logo" data-astrea="logo" alt="" @if ($src) src="{{ $src }}" @else hidden @endif>
            <div class="lc-name">
                <p @class(['lc-title', 'lc-title--long' => mb_strlen($title) > 16]) dir="auto" data-astrea="business">{{ $title }}</p>
                <p class="lc-sub" dir="auto" data-lc="subtitle" @if (! $design['subtitle']) hidden @endif>{{ $design['subtitle'] }}</p>
            </div>
            <p class="lc-count"><span data-astrea="count">{{ $n }}</span> / {{ $max }}</p>
        </div>
        <div class="lc-grid" role="group" aria-label="{{ __('loyalty.public.progress', ['n' => $n, 'max' => $max]) }}">
            @for ($i = 1; $i <= $max; $i++)
                @if ($i === $max)<div class="lc-last">@endif
                <{{ $tag }} @if ($days !== null) type="button" data-stamp="{{ $days[$i] ?? '' }}" @endif @class(['lc-day', 'is-on' => $i <= $n, 'is-new' => $new && $i === $n]) data-astrea-day="{{ $i }}">
                    <span class="lc-stamp" @if ($i < $max) data-lc="icon" @endif>{!! \App\Support\CardDesign::svg($i === $max ? 'star' : $design['icon']) !!}</span>{{ __('loyalty.card.day', ['n' => $i]) }}</{{ $tag }}>
                @if ($i === $max)<p class="lc-gift" lang="{{ app()->getLocale() }}" data-astrea="message">{{ \App\Services\Loyalty\CardDesignService::message($n) }}</p></div>@endif
            @endfor
        </div>
    </div>
</div>
