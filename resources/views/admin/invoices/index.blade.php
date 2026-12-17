<x-layouts.admin :title="__('admin.invoices')" :purpose="__('admin.invoices_purpose')">
    <x-slot:actions><a href="{{ route('admin.invoices.create') }}" class="btn">{{ __('admin.new_invoice') }}</a></x-slot:actions>

    <nav class="flex flex-wrap gap-5 mb-6 text-[13px]" aria-label="{{ __('admin.filter') }}">
        <a href="{{ route('admin.invoices.index') }}" @class(['no-underline', 'font-semibold border-b-2 border-ink' => ! $status && ! $filter, 'text-mute' => $status || $filter])>{{ __('admin.all') }}</a>
        @foreach (['draft', 'issued', 'paid', 'void'] as $s)
            <a href="{{ route('admin.invoices.index', ['status' => $s]) }}" @class(['no-underline', 'font-semibold border-b-2 border-ink' => $status === $s, 'text-mute' => $status !== $s])>{{ __('admin.status.'.$s) }}</a>
        @endforeach
        <a href="{{ route('admin.invoices.index', ['filter' => 'overdue']) }}" @class(['no-underline', 'font-semibold border-b-2 border-ink' => $filter === 'overdue', 'text-mute' => $filter !== 'overdue'])>{{ __('admin.overdue') }}</a>
    </nav>

    @include('admin.invoices._table', ['invoices' => $invoices, 'businessNames' => $businessNames])
    <div class="mt-6">{{ $invoices->links() }}</div>
    <p class="hint mt-6">{{ __('admin.manual_payment_note') }}</p>
</x-layouts.admin>
