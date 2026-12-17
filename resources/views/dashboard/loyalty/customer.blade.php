<x-layouts.owner :title="$customer->name" :purpose="__('loyalty.owner.customer_purpose')">
    @include('dashboard.loyalty._nav')
    @if (session('temporary_pin'))
        <div class="flash flash-success" role="status">{{ __('loyalty.owner.temp_pin', ['pin' => session('temporary_pin')]) }}</div>
    @endif

    <div class="grid lg:grid-cols-[1fr_18rem] gap-10">
        <div>
            <dl class="grid grid-cols-2 sm:grid-cols-4 border-t border-ink text-[14px]">
                <div class="py-4"><dt class="text-[12px] text-mute">{{ __('loyalty.owner.phone') }}</dt><dd dir="ltr" class="num">{{ $customer->phone }}</dd></div>
                <div class="py-4"><dt class="text-[12px] text-mute">{{ __('loyalty.owner.registered') }}</dt><dd>{{ fmt_date($customer->registered_at, true, $business->timezone) }}</dd></div>
                <div class="py-4"><dt class="text-[12px] text-mute">{{ __('loyalty.owner.counter') }}</dt><dd class="num">{{ __('loyalty.owner.n_of_7', ['n' => $summary['visits'], 'max' => \App\Models\LoyaltyCustomer::VISITS_PER_REWARD]) }} · {{ __('loyalty.owner.cycle', ['n' => $summary['cycle']]) }}</dd></div>
                <div class="py-4"><dt class="text-[12px] text-mute">{{ __('loyalty.owner.devices') }}</dt><dd class="num">{{ $devices }}</dd></div>
            </dl>

            <h2 class="section-label border-b border-ink pb-2 mt-10">{{ __('loyalty.owner.visits') }}</h2>
            @if ($visits->isEmpty())
                <x-admin.empty :title="__('loyalty.owner.no_visits')" />
            @else
                <div class="overflow-x-auto"><table class="table">
                    <thead><tr><th>{{ __('loyalty.owner.day_hour') }}</th><th>{{ __('loyalty.owner.visit_no') }}</th><th>{{ __('loyalty.owner.signals') }}</th></tr></thead>
                    <tbody>@foreach ($visits as $v)
                        <tr><td>{{ fmt_date($v->visited_at, true, $business->timezone) }}</td><td class="num">{{ $v->visit_no }} / {{ \App\Models\LoyaltyCustomer::VISITS_PER_REWARD }} · {{ __('loyalty.owner.cycle', ['n' => $v->cycle_no]) }}</td>
                        <td class="text-[13px]">{{ collect($v->signals ?? [])->map(fn ($s) => __('loyalty.owner.flag_type.'.$s))->join(', ') ?: '—' }}</td></tr>
                    @endforeach</tbody>
                </table></div>
            @endif

            <h2 class="section-label border-b border-ink pb-2 mt-10">{{ __('loyalty.owner.rewards') }}</h2>
            @if ($rewards->isEmpty())
                <x-admin.empty :title="__('loyalty.owner.no_rewards')" />
            @else
                <ul class="text-[14px] divide-y divide-rule">@foreach ($rewards as $r)
                    <li class="py-3 flex flex-wrap gap-x-4 justify-between"><span>{{ __('loyalty.owner.cycle', ['n' => $r->cycle_no]) }} · {{ $r->prize?->label ?? __('loyalty.owner.reward_status.'.$r->status) }}</span>
                    <span class="text-mute">@if ($r->code)<span dir="ltr" class="num">{{ $r->code->code }}</span> · @endif{{ $r->prize?->is_no_prize ? __('loyalty.owner.no_prize') : __('loyalty.owner.reward_status.'.$r->status) }}</span></li>
                @endforeach</ul>
            @endif
        </div>

        <aside class="space-y-6">
            @if (auth()->user()->hasBusinessPermission('customers.reset_pin'))
                <div>
                    <h2 class="section-label mb-2">{{ __('loyalty.owner.reset_pin') }}</h2>
                    <p class="text-[13px] text-mute mb-3">{{ __('loyalty.owner.reset_pin_text') }}</p>
                    <x-admin.action :action="route('dashboard.loyalty.reset-pin', $customer)" :label="__('loyalty.owner.reset_pin')" :confirm="__('loyalty.owner.reset_pin_confirm')" />
                </div>
            @endif
            @if (auth()->user()->hasBusinessPermission('fraud.review'))
                <div>
                    <h2 class="section-label mb-2">{{ __('loyalty.owner.access') }}</h2>
                    @if ($customer->status === 'blocked')
                        <x-admin.action :action="route('dashboard.loyalty.block', $customer)" :label="__('loyalty.owner.unblock')"><input type="hidden" name="blocked" value="0"></x-admin.action>
                    @else
                        <x-admin.action :action="route('dashboard.loyalty.block', $customer)" :label="__('loyalty.owner.block')" :confirm="__('loyalty.owner.block_confirm')" danger><input type="hidden" name="blocked" value="1"></x-admin.action>
                    @endif
                </div>
            @endif
            @if ($flags->isNotEmpty())
                <div>
                    <h2 class="section-label mb-2">{{ __('loyalty.owner.nav.review') }}</h2>
                    <ul class="text-[13px] space-y-1">@foreach ($flags as $f)<li>{{ __('loyalty.owner.flag_type.'.$f->type) }} · {{ fmt_date($f->created_at, true, $business->timezone) }} · {{ __('loyalty.owner.flag_status.'.$f->status) }}</li>@endforeach</ul>
                </div>
            @endif
        </aside>
    </div>
</x-layouts.owner>
