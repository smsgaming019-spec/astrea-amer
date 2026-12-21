{{--
    The website's permanent NFC link and QR code, made automatically. Both open the live website and keep
    working after a new design, slug or destination. Counts are real visits through each one (last 30 days).
--}}
@php
    $nfcUrl = $siteLinks['nfc']->tapUrl();
    $qrUrl = $siteLinks['qr']->url();
@endphp
<div class="site-links mt-12" aria-labelledby="site-links-h">
    <h3 id="site-links-h" class="section-label">{{ __('website.links_card.title') }}</h3>
    <p class="hint">{{ __('website.links_card.lede') }}</p>

    <div class="site-links__grid mt-4">
        <div class="site-links__item">
            <p class="site-links__label">{{ __('website.links_card.nfc') }}</p>
            <p class="font-mono text-[13px] break-all mt-1" dir="ltr" data-copy-source="nfc">{{ $nfcUrl }}</p>
            <div class="flex flex-wrap gap-2 mt-3">
                <button type="button" class="btn btn-quiet btn-sm" data-copy="{{ $nfcUrl }}" data-copied="{{ __('website.links_card.copied') }}">{{ __('website.links_card.copy_nfc') }}</button>
                <a href="{{ $r('test', ['kind' => 'nfc']) }}" target="_blank" rel="noopener" class="btn btn-quiet btn-sm">{{ __('website.links_card.test') }}</a>
            </div>
            <p class="site-links__count"><strong class="tabular-nums">{{ number_format($counts['nfc']) }}</strong> {{ __('website.links_card.taps', ['days' => $counts['days']]) }}</p>
        </div>
        <div class="site-links__item site-links__item--qr">
            <p class="site-links__label">{{ __('website.links_card.qr') }}</p>
            <details class="mt-1">
                <summary class="text-[13px] cursor-pointer">{{ __('website.links_card.preview_qr') }}</summary>
                <img src="{{ $r('qr', ['format' => 'svg']) }}" alt="{{ __('website.links_card.qr_alt', ['url' => $qrUrl]) }}" width="160" height="160" class="mt-3 bg-white p-2 rounded-lg border border-rule" loading="lazy">
            </details>
            <p class="font-mono text-[13px] break-all mt-2" dir="ltr">{{ $qrUrl }}</p>
            <div class="flex flex-wrap gap-2 mt-3">
                <a href="{{ $r('qr', ['format' => 'png']) }}" class="btn btn-quiet btn-sm" download>{{ __('website.links_card.download_png') }}</a>
                <a href="{{ $r('qr', ['format' => 'svg']) }}" class="btn btn-quiet btn-sm" download>{{ __('website.links_card.download_svg') }}</a>
                <a href="{{ $r('test', ['kind' => 'qr']) }}" target="_blank" rel="noopener" class="btn btn-quiet btn-sm">{{ __('website.links_card.test') }}</a>
            </div>
            <p class="site-links__count"><strong class="tabular-nums">{{ number_format($counts['qr']) }}</strong> {{ __('website.links_card.scans', ['days' => $counts['days']]) }}</p>
        </div>
    </div>
    <p class="hint mt-3">{{ __('website.links_card.honest') }}</p>
</div>
