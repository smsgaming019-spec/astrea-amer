{{--
    NTAG 424 DNA loyalty link (owner 2026-12-23): opens only the loyalty card; the chip makes a new address on
    every tap. Red like the main link, by owner choice. The secret keys are never on this page.
--}}
<section class="main-link main-link--424" aria-labelledby="ntag424-h">
    <p id="ntag424-h" class="main-link__label">{{ __('website.ntag424.title') }}</p>
    <p class="main-link__url" dir="ltr"><bdi>{{ $ntag424->url() }}</bdi></p>
    <p class="main-link__hint">{{ __('website.ntag424.hint') }}</p>
    <p class="main-link__hint">
        @if (! $ntag424On){{ __('website.ntag424.locked') }}
        @elseif ($ntag424Chips->isEmpty()){{ __('website.ntag424.none') }}
        @else{{ trans_choice('website.ntag424.chips', $ntag424Chips->count(), ['n' => $ntag424Chips->count(), 'when' => fmt_date($ntag424Chips->max('last_tap_at'), true, $business->timezone)]) }}@endif
    </p>
    @if ($admin)
        <form method="POST" action="{{ route('admin.websites.ntag424', $business) }}" class="main-link__actions">@csrf<a href="{{ route('admin.websites.card.edit', $business) }}" class="btn btn-sm">{{ __('card.open') }}</a><button type="submit" class="btn btn-quiet btn-sm">{{ __('website.ntag424.program') }}</button></form>
    @endif
</section>
