{{--
    Business card (owner request 2026-12-24): like the main link of the table stand, but for the business card.
    Its own permanent NFC link and QR code, and an HTML/ZIP file that opens as its own screen.
--}}
@php
    $bcUrl = $cardLinks['nfc']->tapUrl();
    $bcQr = $cardLinks['qr']->url();
    $bc = $business->business_card;
    $bcReport = $bc['report'] ?? [];
    $bcWarn = ($bcReport['missing'] ?? []) || ($bcReport['root_relative'] ?? []) || ($bcReport['skipped'] ?? []);
@endphp
<section class="bcard mt-12" id="business-card" aria-labelledby="bcard-h">
    <h3 id="bcard-h" class="section-label">{{ __('website.bcard.title') }}</h3>
    <p class="hint">{{ __('website.bcard.lede') }}</p>

    <div class="main-links mt-4">
        <div class="main-link">
            <p class="main-link__label">{{ __('website.bcard.link') }}</p>
            <p class="main-link__url" dir="ltr"><bdi>{{ $bcUrl }}</bdi></p>
            <p class="main-link__hint">{{ __('website.bcard.link_hint') }}</p>
            <div class="main-link__actions">
                <button type="button" class="btn btn-sm" data-copy="{{ $bcUrl }}" data-copied="{{ __('website.links_card.copied') }}">{{ __('website.links_card.copy_nfc') }}</button>
                <a href="{{ $r('bcard.test') }}" target="_blank" rel="noopener" class="btn btn-quiet btn-sm">{{ __('website.links_card.test') }}</a>
            </div>
        </div>
        <div class="main-link main-link--qr">
            <p class="main-link__label">{{ __('website.bcard.qr') }}</p>
            <div class="main-qr">
                <img src="{{ $r('bcard.qr', ['format' => 'svg']) }}" alt="{{ __('website.links_card.qr_alt', ['url' => $bcQr]) }}" width="132" height="132" class="main-qr__img" loading="lazy">
                <div class="min-w-0">
                    <p class="main-qr__url" dir="ltr"><bdi>{{ $bcQr }}</bdi></p>
                    <div class="main-link__actions">
                        <a href="{{ $r('bcard.qr', ['format' => 'png']) }}" class="btn btn-sm" download>{{ __('website.links_card.download_png') }}</a>
                        <a href="{{ $r('bcard.qr', ['format' => 'svg']) }}" class="btn btn-quiet btn-sm" download>{{ __('website.links_card.download_svg') }}</a>
                        <button type="button" class="btn btn-quiet btn-sm" data-print-qr="{{ $r('bcard.qr', ['format' => 'png']) }}" data-print-title="{{ $business->label }}" data-print-caption="{{ __('website.main_link.qr_print_caption') }}">{{ __('website.main_link.print') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <p class="hint">{{ __('website.bcard.counts', ['taps' => number_format($cardCounts['nfc']), 'scans' => number_format($cardCounts['qr']), 'days' => $cardCounts['days']]) }}</p>

    <div class="bcard__file">
        <p class="font-medium">{{ $bc ? __('website.bcard.current', ['file' => $bcReport['file'] ?? '']) : __('website.bcard.none') }}</p>
        @if ($bcWarn)
            <ul class="report-list mt-2">
                @if ($bcReport['missing'] ?? [])<li class="is-warn">{{ __('website.report.missing', ['n' => count($bcReport['missing'])]) }} <span class="report-files" dir="ltr">{{ implode(', ', array_slice($bcReport['missing'], 0, 12)) }}</span></li>@endif
                @if ($bcReport['root_relative'] ?? [])<li class="is-warn">{{ __('website.report.root_relative') }} <span class="report-files" dir="ltr">{{ implode(', ', array_slice($bcReport['root_relative'], 0, 8)) }}</span></li>@endif
                @foreach ($bcReport['skipped'] ?? [] as $skip)
                    <li class="is-warn">{{ __('website.report.skipped_'.$skip['reason'], ['file' => $skip['file']]) }}</li>
                @endforeach
            </ul>
        @endif
        @if ($bc && ! $published)<p class="hint">{{ __('website.bcard.links_later') }}</p>@endif

        @if ($canUpload)
            <form method="POST" action="{{ $r('bcard.upload') }}" enctype="multipart/form-data" data-editor-form="bcard" class="mt-4">
                @csrf
                <div class="field">
                    <label for="bcard-file">{{ __('website.bcard.file') }}</label>
                    <input id="bcard-file" type="file" name="card_file" accept=".html,.htm,.zip,text/html,application/zip" required class="text-[13px] max-w-full">
                    <p class="hint">{{ __('website.bcard.file_hint') }}</p>
                    @error('card_file')<p class="error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn mt-2">{{ $bc ? __('website.bcard.replace') : __('website.bcard.upload') }}</button>
            </form>
            @if ($bc)
                <form method="POST" action="{{ $r('bcard.remove') }}" data-editor-form="bcard-remove" data-confirm="{{ __('website.bcard.confirm_remove') }}" class="mt-3">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-quiet btn-sm">{{ __('website.bcard.remove') }}</button>
                </form>
            @endif
        @else
            <p class="editor-note mt-3">{{ __('website.design.upload_by_astrea') }}</p>
        @endif
    </div>
</section>
