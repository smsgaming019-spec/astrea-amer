@php
    $editing = $invoice->exists;
    $rows = old('items', $items);
    while (count($rows) < 5) { $rows[] = ['description' => '', 'quantity' => 1, 'unit_price' => '']; }
@endphp
<x-layouts.admin :title="$editing ? __('admin.edit_invoice') : __('admin.new_invoice')" :purpose="__('admin.invoice_form_purpose')">
    @if (! $editing && $businesses->isEmpty())
        <x-admin.empty :title="__('admin.no_businesses')" :text="__('admin.no_businesses_text')" />
    @else
        <form method="POST" action="{{ $editing ? route('admin.invoices.update', $invoice) : route('admin.invoices.store') }}" class="max-w-3xl" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif
            <input type="hidden" name="subscription_id" value="{{ old('subscription_id', $invoice->subscription_id) }}">

            <div class="grid sm:grid-cols-3 gap-x-6">
                @unless ($editing)
                    <x-admin.field name="business_id" :label="__('admin.business')" required :value="$selectedBusiness" :options="['' => __('admin.choose')] + $businesses->pluck('name_en', 'id')->all()" />
                @endunless
                <x-admin.field name="currency" :label="__('admin.currency')" required :value="$invoice->currency" maxlength="3" />
                <x-admin.field name="due_date" :label="__('admin.due')" type="date" :value="$invoice->due_date?->toDateString()" />
            </div>

            <fieldset class="mt-8">
                <legend class="section-label mb-2">{{ __('admin.items') }}</legend>
                <table class="table">
                    <thead><tr><th>{{ __('admin.description') }}</th><th class="w-24">{{ __('admin.quantity') }}</th><th class="w-36">{{ __('admin.unit_price') }}</th></tr></thead>
                    <tbody>
                    @foreach ($rows as $i => $row)
                        <tr>
                            <td><input class="input py-1.5" name="items[{{ $i }}][description]" value="{{ $row['description'] }}" aria-label="{{ __('admin.description') }} {{ $i + 1 }}">@error("items.$i.description")<p class="error">{{ $message }}</p>@enderror</td>
                            <td><input class="input py-1.5" type="number" step="0.01" min="0" name="items[{{ $i }}][quantity]" value="{{ $row['quantity'] }}" aria-label="{{ __('admin.quantity') }} {{ $i + 1 }}">@error("items.$i.quantity")<p class="error">{{ $message }}</p>@enderror</td>
                            <td><input class="input py-1.5" type="number" step="0.01" min="0" name="items[{{ $i }}][unit_price]" value="{{ $row['unit_price'] }}" aria-label="{{ __('admin.unit_price') }} {{ $i + 1 }}">@error("items.$i.unit_price")<p class="error">{{ $message }}</p>@enderror</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @error('items')<p class="error">{{ $message }}</p>@enderror
                <p class="hint">{{ __('admin.items_hint') }}</p>
            </fieldset>

            <div class="grid sm:grid-cols-3 gap-x-6">
                <x-admin.field name="tax" :label="__('admin.tax')" type="number" step="0.01" min="0" :value="$invoice->tax" :hint="__('admin.tax_hint')" />
            </div>
            <x-admin.field name="notes" type="textarea" :label="__('admin.notes')" :value="$invoice->notes" />

            <div class="mt-8 flex gap-3">
                <button type="submit" class="btn">{{ $editing ? __('admin.save') : __('admin.save_draft') }}</button>
                <a href="{{ $editing ? route('admin.invoices.show', $invoice) : route('admin.invoices.index') }}" class="btn btn-quiet">{{ __('admin.cancel') }}</a>
            </div>
            <p class="hint mt-4">{{ __('admin.draft_note') }}</p>
        </form>
    @endif
</x-layouts.admin>
