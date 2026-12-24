<x-layouts.admin :title="__('admin.invoices')" :purpose="__('admin.invoices_purpose')">
    <x-slot:actions><a href="{{ route('admin.invoices.create') }}" class="btn">{{ __('admin.new_invoice') }}</a></x-slot:actions>

    <x-pill-tabs :label="__('admin.filter')" :tabs="[
        [__('admin.all'), route('admin.invoices.index'), ! $status && ! $filter],
        ...array_map(fn ($s) => [__('admin.status.'.$s), route('admin.invoices.index', ['status' => $s]), $status === $s], ['draft', 'issued', 'paid', 'void']),
        [__('admin.overdue'), route('admin.invoices.index', ['filter' => 'overdue']), $filter === 'overdue'],
    ]" />

    @include('admin.invoices._table', ['invoices' => $invoices, 'businessNames' => $businessNames])
    <div class="mt-6">{{ $invoices->links() }}</div>
    <p class="hint mt-6">{{ __('admin.manual_payment_note') }}</p>
</x-layouts.admin>
