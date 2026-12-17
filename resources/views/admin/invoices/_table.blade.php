@if ($invoices->isEmpty())
    <x-admin.empty :title="__('admin.no_invoices')" />
@else
    <table class="table">
        <thead><tr><th>{{ __('admin.number') }}</th>@if ($businessNames)<th>{{ __('admin.business') }}</th>@endif<th>{{ __('admin.status_label') }}</th><th class="num">{{ __('admin.total') }}</th><th>{{ __('admin.due') }}</th><th>{{ __('admin.paid') }}</th></tr></thead>
        <tbody>
        @foreach ($invoices as $inv)
            @php $overdue = $inv->status === 'issued' && $inv->due_date && $inv->due_date->isPast() && ! $inv->due_date->isToday(); @endphp
            <tr>
                <td><a href="{{ route('admin.invoices.show', $inv) }}" class="font-medium">{{ $inv->number ?? __('admin.draft_number', ['id' => $inv->id]) }}</a></td>
                @if ($businessNames)<td>{{ $businessNames[$inv->business_id] ?? '—' }}</td>@endif
                <td><x-admin.status :value="$inv->status" />@if($overdue)<span class="block text-danger text-[11px]">{{ __('admin.overdue') }}</span>@endif</td>
                <td class="num">{{ fmt_money($inv->total, $inv->currency) }}</td>
                <td>{{ fmt_date($inv->due_date) }}</td>
                <td>{{ fmt_date($inv->paid_at) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
