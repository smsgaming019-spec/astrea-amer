<x-layouts.owner :title="__('owner.nav_cards')" :purpose="__('nfc.owner.purpose')">
    @if ($siteLinks)
        <div class="mb-10 -mt-6">@include('website._site-links')</div>
    @endif
    <section aria-labelledby="qr-title">
        <h2 id="qr-title" class="section-label border-b border-ink pb-2">{{ __('nfc.owner.qr_codes') }}</h2>
        @foreach ($qrCodes as $qr)
            <div class="grid sm:grid-cols-[7rem_1fr] gap-5 py-5 border-b border-rule">
                <img src="{{ route('dashboard.cards.qr-image', [$qr, 'svg']) }}" alt="" width="112" height="112" class="border border-rule" loading="lazy">
                <div class="min-w-0">
                    <p class="font-medium">{{ $qr->label ?: __('nfc.owner.main_qr') }} @if($qr->status !== 'active')<span class="status status-off ms-2">{{ __('nfc.status.'.$qr->status) }}</span>@endif</p>
                    <p class="text-[13px] text-mute break-all mt-1" dir="ltr">{{ $qr->url() }}</p>
                    <p class="text-[13px] mt-1">{{ $qr->destination_url ? __('nfc.owner.leads_to', ['url' => $qr->destination_url]) : __('nfc.owner.leads_to_page') }}</p>
                    @if ($qr->status === 'active')
                        <p class="mt-3 flex flex-wrap gap-4 text-[13px]">
                            <a href="{{ route('dashboard.cards.qr-image', [$qr, 'png']) }}">{{ __('nfc.download_png') }}</a>
                            <a href="{{ route('dashboard.cards.qr-image', [$qr, 'svg']) }}">{{ __('nfc.download_svg') }}</a>
                            <a href="{{ route('dashboard.cards.qr-image', [$qr, 'eps']) }}">{{ __('nfc.download_eps') }}</a>
                        </p>
                    @endif
                </div>
            </div>
        @endforeach
        <p class="hint mt-3">{{ __('nfc.owner.qr_hint') }}</p>
    </section>

    <section class="mt-12" aria-labelledby="cards-title">
        <h2 id="cards-title" class="section-label border-b border-ink pb-2">{{ __('nfc.owner.cards') }}</h2>
        @if ($cards->isEmpty())
            <x-admin.empty :title="__('nfc.owner.no_cards')" :text="__('nfc.owner.no_cards_text')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>{{ __('nfc.card') }}</th><th>{{ __('nfc.purpose_label') }}</th><th>{{ __('admin.status_label') }}</th><th>{{ __('nfc.owner.last_used') }}</th><th>{{ __('nfc.printed_qr') }}</th></tr></thead>
                <tbody>
                @foreach ($cards as $c)
                    <tr>
                        <td><span class="font-medium">{{ $c->label ?: strtoupper($c->uid) }}</span><span class="block text-[12px] text-mute">{{ __('nfc.color.'.$c->card_color) }} · {{ __('nfc.form.'.$c->form) }} · {{ strtoupper($c->chip_type) }}</span></td>
                        <td>{{ __('nfc.purpose.'.$c->purpose) }}</td>
                        <td><x-admin.status :value="$c->status" /></td>
                        <td>{{ isset($lastVisit[$c->id]) ? fmt_date(\Carbon\Carbon::parse($lastVisit[$c->id]), true, $business->timezone) : '—' }}</td>
                        <td class="text-[13px]"><a href="{{ route('dashboard.cards.card-qr', [$c, 'png']) }}">PNG</a> · <a href="{{ route('dashboard.cards.card-qr', [$c, 'svg']) }}">SVG</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>

    <section class="mt-12 border-s-2 border-signal ps-4 max-w-prose" aria-labelledby="limits-title">
        <h2 id="limits-title" class="section-label mb-2">{{ __('nfc.limits_title') }}</h2>
        <ul class="text-[14px] space-y-1.5 list-disc ps-4">
            @foreach (__('nfc.limits') as $line)<li>{{ $line }}</li>@endforeach
        </ul>
    </section>
</x-layouts.owner>
