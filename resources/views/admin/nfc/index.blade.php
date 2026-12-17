<x-layouts.admin :title="__('admin.nav_nfc')" :purpose="__('nfc.admin_purpose')">
    <x-slot:actions>
        <a href="{{ route('admin.nfc.export', array_filter(['status' => $status, 'business' => $businessId])) }}" class="btn btn-quiet">{{ __('nfc.export_csv') }}</a>
        <a href="{{ route('admin.nfc.create') }}" class="btn">{{ __('nfc.new_cards') }}</a>
    </x-slot:actions>

    <dl class="flex flex-wrap gap-x-8 gap-y-2 text-[13px] mb-6">
        @foreach (\App\Models\NfcCard::STATUSES as $s)
            <div><dt class="inline text-mute">{{ __('admin.status.'.$s) }}</dt> <dd class="inline tabular-nums font-medium">{{ $counts[$s] ?? 0 }}</dd></div>
        @endforeach
    </dl>

    <form method="GET" class="flex flex-wrap gap-3 items-end mb-6">
        <x-admin.field name="q" :label="__('nfc.search_card')" :value="$q" class="py-1.5" />
        <x-admin.field name="status" :label="__('admin.status_label')" :value="$status" :options="['' => __('admin.all')] + collect(\App\Models\NfcCard::STATUSES)->mapWithKeys(fn ($s) => [$s => __('admin.status.'.$s)])->all()" class="py-1.5" />
        <x-admin.field name="business" :label="__('admin.business')" :value="$businessId" :options="['' => __('admin.all')] + $businesses->all()" class="py-1.5" />
        <button type="submit" class="btn btn-quiet">{{ __('admin.filter') }}</button>
    </form>

    <section aria-labelledby="cards-title">
        <h2 id="cards-title" class="section-label border-b border-ink pb-2">{{ __('nfc.cards') }}</h2>
        @if ($cards->isEmpty())
            <x-admin.empty :title="$q || $status || $businessId ? __('admin.no_results') : __('nfc.no_cards')" :text="$q || $status || $businessId ? null : __('nfc.no_cards_text')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>{{ __('nfc.card_id') }}</th><th>{{ __('admin.business') }}</th><th>{{ __('nfc.purpose_label') }}</th><th>{{ __('nfc.hardware') }}</th><th>{{ __('nfc.destination') }}</th><th>{{ __('admin.status_label') }}</th></tr></thead>
                <tbody>
                @foreach ($cards as $c)
                    <tr>
                        <td><a href="{{ route('admin.nfc.show', $c) }}" class="font-medium font-mono">{{ strtoupper($c->uid) }}</a>@if($c->label)<span class="block text-[12px] text-mute">{{ $c->label }}</span>@endif</td>
                        <td>{{ $c->business?->label ?? '—' }}</td>
                        <td>{{ __('nfc.purpose.'.$c->purpose) }}</td>
                        <td class="text-[13px]">{{ strtoupper($c->chip_type) }} · {{ __('nfc.color.'.$c->card_color) }} · {{ __('nfc.form.'.$c->form) }}</td>
                        <td class="text-[13px]">{{ $c->destination_url ? __('nfc.custom_destination') : ($c->business ? __('nfc.business_page') : '—') }}</td>
                        <td><x-admin.status :value="$c->status" /></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="mt-6">{{ $cards->links() }}</div>
        @endif
    </section>

    <section class="mt-14" aria-labelledby="qr-title">
        <h2 id="qr-title" class="section-label border-b border-ink pb-2">{{ __('nfc.qr_codes') }}</h2>
        <p class="hint mt-3">{{ __('nfc.qr_codes_hint') }}</p>
        @if ($qrCodes->isNotEmpty())
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>{{ __('nfc.code') }}</th><th>{{ __('admin.business') }}</th><th>{{ __('nfc.label') }}</th><th>{{ __('nfc.destination') }}</th><th>{{ __('admin.status_label') }}</th><th>{{ __('nfc.download') }}</th></tr></thead>
                <tbody>
                @foreach ($qrCodes as $qr)
                    <tr>
                        <td class="font-mono">{{ strtoupper($qr->code) }}</td>
                        <td>{{ $qr->business?->label }}</td>
                        <td>
                            <details>
                                <summary class="cursor-pointer">{{ $qr->label ?: __('nfc.owner.main_qr') }}</summary>
                                <form method="POST" action="{{ route('admin.nfc.qr.update', $qr) }}" class="mt-2 space-y-2 min-w-[16rem]" data-confirm="{{ __('nfc.confirm_qr_update') }}">
                                    @csrf @method('PUT')
                                    <input type="text" name="label" value="{{ $qr->label }}" maxlength="80" class="input py-1.5" aria-label="{{ __('nfc.label') }}" placeholder="{{ __('nfc.label') }}">
                                    <input type="url" name="destination_url" value="{{ $qr->destination_url }}" class="input py-1.5" aria-label="{{ __('nfc.destination') }}" placeholder="{{ __('nfc.destination_placeholder') }}">
                                    <select name="status" class="input py-1.5" aria-label="{{ __('admin.status_label') }}">
                                        <option value="active" @selected($qr->status === 'active')>{{ __('admin.status.active') }}</option>
                                        <option value="inactive" @selected($qr->status === 'inactive')>{{ __('admin.status.inactive') }}</option>
                                    </select>
                                    <button type="submit" class="btn btn-quiet">{{ __('admin.save') }}</button>
                                </form>
                            </details>
                        </td>
                        <td class="text-[13px]">{{ $qr->destination_url ?: __('nfc.business_page') }}</td>
                        <td><x-admin.status :value="$qr->status" /></td>
                        <td class="text-[13px] whitespace-nowrap"><a href="{{ route('admin.nfc.qr.image', [$qr, 'png']) }}">PNG</a> · <a href="{{ route('admin.nfc.qr.image', [$qr, 'svg']) }}">SVG</a> · <a href="{{ route('admin.nfc.qr.image', [$qr, 'eps']) }}">EPS</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif

        <form method="POST" action="{{ route('admin.nfc.qr.store') }}" class="mt-6 max-w-3xl border-t border-rule pt-4" novalidate>
            @csrf
            <p class="text-[14px] font-medium">{{ __('nfc.new_qr') }}</p>
            <div class="grid sm:grid-cols-3 gap-x-6">
                <x-admin.field name="business_id" :label="__('admin.business')" :value="$businessId" required :options="['' => '—'] + $businesses->all()" />
                <x-admin.field name="label" :label="__('nfc.label')" required maxlength="80" :hint="__('nfc.label_hint')" />
                <x-admin.field name="destination_url" :label="__('nfc.destination')" type="url" :hint="__('nfc.destination_hint')" />
            </div>
            <button type="submit" class="btn mt-5">{{ __('nfc.create_qr') }}</button>
        </form>
    </section>
</x-layouts.admin>
