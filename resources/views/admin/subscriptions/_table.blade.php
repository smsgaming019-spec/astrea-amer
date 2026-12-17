@if ($subs->isEmpty())
    <x-admin.empty :title="__('admin.no_subscriptions')" :text="__('admin.no_subscriptions_text')" />
@else
    <table class="table">
        <thead><tr>
            @if ($businessNames)<th>{{ __('admin.business') }}</th>@endif
            <th>{{ __('admin.bundle') }}</th><th>{{ __('admin.status_label') }}</th><th class="num">{{ __('admin.amount') }}</th><th>{{ __('admin.starts') }}</th><th>{{ __('admin.expires') }}</th><th class="num">{{ __('admin.days_left') }}</th>
        </tr></thead>
        <tbody>
        @foreach ($subs as $s)
            @php $left = in_array($s->status, ['active', 'grace']) ? \App\Services\SubscriptionService::daysLeft($s) : null; @endphp
            <tr>
                @if ($businessNames)<td><a href="{{ route('admin.subscriptions.show', $s) }}" class="font-medium">{{ $businessNames[$s->business_id] ?? '—' }}</a></td>@endif
                <td>@if (! $businessNames)<a href="{{ route('admin.subscriptions.show', $s) }}">@endif{{ $s->bundle_id ? ($bundleNames[$s->bundle_id] ?? '—') : __('admin.base_plan') }}@if (! $businessNames)</a>@endif</td>
                <td><x-admin.status :value="$s->status" /></td>
                <td class="num">{{ fmt_money($s->amount, $s->currency) }}<span class="block text-mute text-[11px]">{{ __('admin.period.'.$s->period) }}</span></td>
                <td>{{ fmt_date($s->starts_at) }}</td>
                <td>{{ $s->expires_at ? fmt_date($s->expires_at) : __('admin.no_end') }}@if($s->status === 'grace')<span class="block text-signal text-[11px]">{{ __('admin.grace_until', ['date' => fmt_date($s->grace_ends_at)]) }}</span>@endif</td>
                <td @class(['num', 'text-signal' => $left !== null && $left <= 7])>{{ $left ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
