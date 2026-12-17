<x-layouts.admin :title="__('nfc.card').' '.strtoupper($card->uid)" :purpose="__('nfc.card_purpose')">
    <x-slot:actions><a href="{{ route('admin.nfc.index') }}" class="btn btn-quiet">{{ __('admin.nav_nfc') }}</a></x-slot:actions>

    <div class="grid lg:grid-cols-[1fr_20rem] gap-10">
        <div class="space-y-10 min-w-0">
            <section>
                <h2 class="section-label border-b border-ink pb-2 mb-3">{{ __('admin.details') }}</h2>
                <x-admin.dl :items="[
                    __('admin.status_label') => __('admin.status.'.$card->status),
                    __('admin.business') => $card->business?->label ?? '—',
                    __('nfc.purpose_label') => __('nfc.purpose.'.$card->purpose),
                    __('nfc.hardware') => strtoupper($card->chip_type).' · '.__('nfc.color.'.$card->card_color).' · '.__('nfc.form.'.$card->form),
                    __('nfc.chip_url') => $card->tapUrl(),
                    __('nfc.printed_qr_url') => $card->printedQrUrl(),
                    __('nfc.destination') => $card->destination_url ?: ($card->business ? __('nfc.business_page') : '—'),
                    __('nfc.chip_counter') => $card->last_chip_counter ?? '—',
                    __('nfc.assigned_at') => $card->assigned_at ? fmt_date($card->assigned_at, true) : '—',
                ]" />
                <p class="hint mt-3">{{ __('nfc.program_hint') }}</p>
            </section>

            <section>
                <h2 class="section-label border-b border-ink pb-2">{{ __('nfc.usage') }}</h2>
                <dl class="grid grid-cols-2 sm:grid-cols-4 mt-2">
                    @foreach (['nfc_30' => 'taps_30', 'qr_30' => 'scans_30', 'nfc' => 'taps_all', 'qr' => 'scans_all'] as $k => $label)
                        <div class="py-3"><dt class="text-[12px] text-mute">{{ __('nfc.'.$label) }}</dt><dd class="text-[22px] font-semibold tabular-nums">{{ $stats[$k] }}</dd></div>
                    @endforeach
                </dl>
                <p class="text-[13px] text-mute">{{ __('nfc.last_use') }}: {{ $stats['last'] ? fmt_date(\Carbon\Carbon::parse($stats['last']), true) : '—' }}</p>
                <p class="hint">{{ __('nfc.a.honest') }}</p>
            </section>

            @if ($card->business)
                <section>
                    <h2 class="section-label border-b border-ink pb-2">{{ __('nfc.settings') }}</h2>
                    <form method="POST" action="{{ route('admin.nfc.update', $card) }}" class="max-w-2xl" data-confirm="{{ __('nfc.confirm_card_update') }}" novalidate>
                        @csrf @method('PUT')
                        <x-admin.field name="label" :label="__('nfc.label')" :value="$card->label" maxlength="80" :hint="__('nfc.label_hint')" />
                        <x-admin.field name="destination_url" :label="__('nfc.destination')" :value="$card->destination_url" type="url" :hint="__('nfc.destination_hint')" />
                        <x-admin.field name="notes" :label="__('nfc.notes')" :value="$card->notes" type="textarea" />
                        <button type="submit" class="btn mt-5">{{ __('admin.save') }}</button>
                    </form>
                </section>
            @endif

            <section>
                <h2 class="section-label border-b border-ink pb-2">{{ __('nfc.history') }}</h2>
                @forelse ($history as $log)
                    <div class="py-2.5 border-b border-rule text-[13px] flex justify-between gap-4">
                        <span><code>{{ $log->action }}</code>@if(! empty($log->after['reason'])) — {{ $log->after['reason'] }}@endif</span>
                        <span class="text-mute whitespace-nowrap">{{ fmt_date($log->created_at, true) }}</span>
                    </div>
                @empty
                    <p class="py-3 text-[13px] text-mute">{{ __('nfc.no_history') }}</p>
                @endforelse
            </section>
        </div>

        <aside class="space-y-8">
            <section class="border-t border-ink pt-4">
                <h2 class="section-label mb-3">{{ __('nfc.printed_qr') }}</h2>
                <img src="{{ route('admin.nfc.card-qr', [$card, 'svg']) }}" alt="" width="160" height="160" class="border border-rule">
                <p class="mt-3 text-[13px]"><a href="{{ route('admin.nfc.card-qr', [$card, 'png']) }}">PNG</a> · <a href="{{ route('admin.nfc.card-qr', [$card, 'svg']) }}">SVG</a> · <a href="{{ route('admin.nfc.card-qr', [$card, 'eps']) }}">EPS</a></p>
            </section>

            <section class="border-t border-rule pt-4">
                <h2 class="section-label mb-3">{{ $card->business ? __('nfc.move_card') : __('nfc.assign_card') }}</h2>
                <form method="POST" action="{{ route('admin.nfc.assign', $card) }}" data-confirm="{{ __('nfc.confirm_assign') }}" novalidate>
                    @csrf
                    <x-admin.field name="business_id" :label="__('admin.business')" :value="$card->business_id" required :options="['' => '—'] + $businesses->all()" />
                    <x-admin.field name="purpose" :label="__('nfc.purpose_label')" :value="$card->purpose" required :options="collect(\App\Models\NfcCard::PURPOSES)->mapWithKeys(fn ($p) => [$p => __('nfc.purpose.'.$p)])->all()" />
                    <button type="submit" class="btn btn-quiet mt-4">{{ $card->business ? __('nfc.move_card') : __('nfc.assign_card') }}</button>
                </form>
            </section>

            @if ($card->business)
                <section class="border-t border-rule pt-4 space-y-3">
                    <h2 class="section-label">{{ __('admin.status_actions') }}</h2>
                    @if ($card->status !== 'active')
                        <x-admin.action :action="route('admin.nfc.status', $card)" :label="__('nfc.activate')" :confirm="__('nfc.confirm_activate')"><input type="hidden" name="status" value="active"></x-admin.action>
                    @endif
                    @if ($card->status === 'active')
                        <x-admin.action :action="route('admin.nfc.status', $card)" :label="__('nfc.deactivate')" :confirm="__('nfc.confirm_deactivate')"><input type="hidden" name="status" value="inactive"></x-admin.action>
                    @endif
                    @if ($card->status !== 'lost')
                        <x-admin.action :action="route('admin.nfc.status', $card)" :label="__('nfc.mark_lost')" :confirm="__('nfc.confirm_lost')" danger><input type="hidden" name="status" value="lost"></x-admin.action>
                    @endif
                    <x-admin.action :action="route('admin.nfc.unassign', $card)" :label="__('nfc.unassign')" :confirm="__('nfc.confirm_unassign')" reason danger />
                </section>
            @endif

            <section class="border-t border-rule pt-4 text-[13px]">
                <h2 class="section-label mb-2">{{ __('nfc.limits_title') }}</h2>
                <ul class="list-disc ps-4 space-y-1 text-mute">@foreach (__('nfc.limits') as $line)<li>{{ $line }}</li>@endforeach</ul>
            </section>
        </aside>
    </div>
</x-layouts.admin>
