{{-- Invoices as cards: number, state, total, due and paid dates. --}}
@if ($invoices->isEmpty())
    <x-admin.empty :title="__('admin.no_invoices')" />
@else
    <x-cards>
        @foreach ($invoices as $inv)
            @php $overdue = $inv->status === 'issued' && $inv->due_date && $inv->due_date->isPast() && ! $inv->due_date->isToday(); @endphp
            <x-item :title="$inv->number ?? __('admin.draft_number', ['id' => $inv->id])" :href="route('admin.invoices.show', $inv)" :sub="$businessNames ? ($businessNames[$inv->business_id] ?? '—') : null"
                :figure="fmt_money($inv->total, $inv->currency)" :facts="[__('admin.due') => fmt_date($inv->due_date), __('admin.paid') => $inv->paid_at ? fmt_date($inv->paid_at) : null]">
                <x-slot:status><x-admin.status :value="$inv->status" />@if ($overdue)<span class="status status-danger">{{ __('admin.overdue') }}</span>@endif</x-slot:status>
                <x-slot:actions><a href="{{ route('admin.invoices.show', $inv) }}" class="btn btn-quiet btn-sm">{{ __('admin.open') }}<span class="sr-only"> — {{ $inv->number }}</span></a></x-slot:actions>
            </x-item>
        @endforeach
    </x-cards>
@endif
