{{--
    The business's main link and QR code, shown first so they are never lost (owner 2026-12-23).
    Main link = the permanent NFC link that goes on the NFC card; QR code = its own tracked address, ready
    to download or print. Both are unique per business and keep working after a new design, address or
    destination. Marked in red by owner decision (the one exception to "red only for errors").
--}}
@php
    $mainUrl = $siteLinks['nfc']->tapUrl();
    $qrUrl = $siteLinks['qr']->url();
@endphp
<div class="main-links">
    <section class="main-link" aria-labelledby="main-link-h" @if (session('just_published')) data-just-published @endif>
        <p id="main-link-h" class="main-link__label">
            {{ session('just_published') ? __('website.main_link.published') : __('website.main_link.title') }}
        </p>
        <p class="main-link__url" dir="ltr"><bdi>{{ $mainUrl }}</bdi></p>
        <p class="main-link__hint">{{ __('website.main_link.hint') }}</p>
        <div class="main-link__actions">
            <button type="button" class="btn btn-sm" data-copy="{{ $mainUrl }}" data-copied="{{ __('website.links_card.copied') }}">{{ __('website.main_link.copy') }}</button>
            <a href="{{ $r('test', ['kind' => 'nfc']) }}" target="_blank" rel="noopener" class="btn btn-quiet btn-sm">{{ __('website.links_card.test') }}</a>
        </div>
    </section>

    <section class="main-link main-link--qr" aria-labelledby="main-qr-h">
        <p id="main-qr-h" class="main-link__label">{{ __('website.main_link.qr_title') }}</p>
        <div class="main-qr">
            <img src="{{ $r('qr', ['format' => 'svg']) }}" alt="{{ __('website.links_card.qr_alt', ['url' => $qrUrl]) }}" width="132" height="132" class="main-qr__img" data-qr-image>
            <div class="min-w-0">
                <p class="main-qr__url" dir="ltr"><bdi>{{ $qrUrl }}</bdi></p>
                <p class="main-link__hint">{{ __('website.main_link.qr_hint') }}</p>
                <div class="main-link__actions">
                    <a href="{{ $r('qr', ['format' => 'png']) }}" class="btn btn-sm" download>{{ __('website.links_card.download_png') }}</a>
                    <a href="{{ $r('qr', ['format' => 'svg']) }}" class="btn btn-quiet btn-sm" download>{{ __('website.links_card.download_svg') }}</a>
                    <button type="button" class="btn btn-quiet btn-sm" data-print-qr="{{ $r('qr', ['format' => 'png']) }}" data-print-title="{{ $business->label }}" data-print-caption="{{ __('website.main_link.qr_print_caption') }}">{{ __('website.main_link.print') }}</button>
                </div>
            </div>
        </div>
    </section>

    @include('website._ntag424')
</div>
