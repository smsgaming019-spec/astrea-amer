<x-layouts.owner :title="__('owner.nav_cards')" :purpose="__('nfc.owner.purpose')">
    @if ($siteLinks)
        <div class="mb-10 -mt-6">@include('website._site-links')</div>
    @endif
    <div>
        <h2 id="qr-title" class="section-title mb-4">{{ __('nfc.owner.qr_codes') }}</h2>
        <x-cards>
            @foreach ($qrCodes as $qr)
                <x-item :title="$qr->label ?: __('nfc.owner.main_qr')" class="item--qr-big" :sub="$qr->url()">
                    @if ($qr->status !== 'active')<x-slot:status><span class="status status-off">{{ __('nfc.status.'.$qr->status) }}</span></x-slot:status>
                    @endif
                    <img src="{{ route('dashboard.cards.qr-image', [$qr, 'svg']) }}" alt="" width="160" height="160" class="item__qr" loading="lazy">
                    <p class="item__text">{{ $qr->destination_url ? __('nfc.owner.leads_to', ['url' => $qr->destination_url]) : __('nfc.owner.leads_to_page') }}</p>
                    @if ($qr->status === 'active')
                        <x-slot:actions>
                            @foreach (['png', 'svg', 'eps'] as $x)<a href="{{ route('dashboard.cards.qr-image', [$qr, $x]) }}" class="btn btn-quiet btn-sm" aria-label="{{ __('nfc.download_'.$x) }}">{{ strtoupper($x) }}</a>@endforeach
                        </x-slot:actions>
                    @endif
                </x-item>
            @endforeach
        </x-cards>
        <p class="hint mt-3">{{ __('nfc.owner.qr_hint') }}</p>
    </div>

    <div class="mt-12">
        <h2 id="cards-title" class="section-title mb-4">{{ __('nfc.owner.cards') }}</h2>
        @if ($cards->isEmpty())
            <x-admin.empty :title="__('nfc.owner.no_cards')" :text="__('nfc.owner.no_cards_text')" />
        @else
            <x-cards>
                @foreach ($cards as $c)
                    <x-item :title="$c->label ?: strtoupper($c->uid)" :sub="__('nfc.color.'.$c->card_color).' · '.__('nfc.form.'.$c->form).' · '.strtoupper($c->chip_type)"
                        :facts="[__('nfc.purpose_label') => __('nfc.purpose.'.$c->purpose), __('nfc.owner.last_used') => isset($lastVisit[$c->id]) ? fmt_date(\Carbon\Carbon::parse($lastVisit[$c->id]), true, $business->timezone) : '—']">
                        <x-slot:status><x-admin.status :value="$c->status" /></x-slot:status>
                        <p class="item__links">{{ __('nfc.printed_qr') }}: <a href="{{ route('dashboard.cards.card-qr', [$c, 'png']) }}">PNG</a> <a href="{{ route('dashboard.cards.card-qr', [$c, 'svg']) }}">SVG</a></p>
                    </x-item>
                @endforeach
            </x-cards>
        @endif
    </div>

    <section class="mt-12 border-s-2 border-signal ps-4 max-w-prose" aria-labelledby="limits-title">
        <h2 id="limits-title" class="section-label mb-2">{{ __('nfc.limits_title') }}</h2>
        <ul class="text-[14px] space-y-1.5 list-disc ps-4">
            @foreach (__('nfc.limits') as $line)<li>{{ $line }}</li>@endforeach
        </ul>
    </section>
</x-layouts.owner>
