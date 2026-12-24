{{-- Subscriptions as cards: who, which plan, price, dates and days left. --}}
@if ($subs->isEmpty())
    <x-admin.empty :title="__('admin.no_subscriptions')" :text="__('admin.no_subscriptions_text')" />
@else
    <x-cards>
        @foreach ($subs as $s)
            @php
                $left = in_array($s->status, ['active', 'grace']) ? \App\Services\SubscriptionService::daysLeft($s) : null;
                $plan = $s->bundle_id ? ($bundleNames[$s->bundle_id] ?? '—') : __('admin.base_plan');
                $who = $businessNames ? ($businessNames[$s->business_id] ?? '—') : $plan;
            @endphp
            <x-item :title="$who" :href="route('admin.subscriptions.show', $s)" :sub="$businessNames ? $plan : null"
                :figure="fmt_money($s->amount, $s->currency)" :unit="__('admin.period.'.$s->period)"
                :facts="[__('admin.starts') => fmt_date($s->starts_at), __('admin.expires') => $s->expires_at ? fmt_date($s->expires_at) : __('admin.no_end')]">
                <x-slot:status><x-admin.status :value="$s->status" /></x-slot:status>
                @if ($s->status === 'grace')<p class="item__note is-alert">{{ __('admin.grace_until', ['date' => fmt_date($s->grace_ends_at)]) }}</p>
                @elseif ($left !== null)<p @class(['item__note', 'is-alert' => $left <= 7])>{{ trans_choice('admin.days_left', $left, ['n' => $left]) }}</p>@endif
                <x-slot:actions><a href="{{ route('admin.subscriptions.show', $s) }}" class="btn btn-quiet btn-sm">{{ __('admin.open') }}<span class="sr-only"> — {{ $who }}</span></a></x-slot:actions>
            </x-item>
        @endforeach
    </x-cards>
@endif
