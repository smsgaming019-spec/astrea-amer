<x-layouts.admin :title="__('nfc.new_cards')" :purpose="__('nfc.new_cards_purpose')">
    <form method="POST" action="{{ route('admin.nfc.store') }}" class="max-w-2xl" data-confirm="{{ __('nfc.confirm_batch') }}" novalidate>
        @csrf
        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="count" :label="__('nfc.count')" type="number" value="1" min="1" max="500" required :hint="__('nfc.count_hint')" />
            <x-admin.field name="business_id" :label="__('nfc.assign_to')" :options="['' => __('nfc.keep_unassigned')] + $businesses->all()" :hint="__('nfc.assign_hint')" />
            <x-admin.field name="purpose" :label="__('nfc.purpose_label')" required :options="collect(\App\Models\NfcCard::PURPOSES)->mapWithKeys(fn ($p) => [$p => __('nfc.purpose.'.$p)])->all()" :hint="__('nfc.purpose_hint')" />
            <x-admin.field name="chip_type" :label="__('nfc.chip')" value="ntag215" required :options="['ntag213' => 'NTAG213', 'ntag215' => 'NTAG215', 'ntag424' => 'NTAG 424 DNA']" :hint="__('nfc.chip_hint')" />
            <x-admin.field name="card_color" :label="__('nfc.color_label')" required :options="collect(\App\Models\NfcCard::COLORS)->mapWithKeys(fn ($c) => [$c => __('nfc.color.'.$c)])->all()" />
            <x-admin.field name="form" :label="__('nfc.form_label')" required :options="collect(\App\Models\NfcCard::FORMS)->mapWithKeys(fn ($f) => [$f => __('nfc.form.'.$f)])->all()" />
        </div>
        <x-admin.field name="label" :label="__('nfc.label')" maxlength="80" :hint="__('nfc.batch_label_hint')" />
        <div class="mt-8 flex gap-3">
            <button type="submit" class="btn">{{ __('nfc.create_cards') }}</button>
            <a href="{{ route('admin.nfc.index') }}" class="btn btn-quiet">{{ __('admin.cancel') }}</a>
        </div>
        <p class="hint mt-4">{{ __('nfc.after_create') }}</p>
    </form>
</x-layouts.admin>
