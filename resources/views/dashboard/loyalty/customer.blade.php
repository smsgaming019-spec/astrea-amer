<x-layouts.owner :title="$customer->name" :purpose="__('loyalty.owner.customer_purpose')">
    @include('dashboard.loyalty._nav')
    @if (session('temporary_pin'))
        <div class="flash flash-success" role="status">{{ __('loyalty.owner.temp_pin', ['pin' => session('temporary_pin')]) }}</div>
    @endif

    <div class="grid lg:grid-cols-[1fr_18rem] gap-8 items-start">
        <div class="min-w-0">
            <dl class="figures figures--text">
                <div><dt>{{ __('loyalty.owner.phone') }}</dt><dd><bdi dir="ltr">{{ $customer->phone }}</bdi></dd></div>
                <div><dt>{{ __('loyalty.owner.registered') }}</dt><dd>{{ fmt_date($customer->registered_at, true, $business->timezone) }}</dd></div>
                <div><dt>{{ __('loyalty.owner.counter') }}</dt><dd>{{ __('loyalty.owner.n_of_7', ['n' => $summary['visits'], 'max' => \App\Models\LoyaltyCustomer::VISITS_PER_REWARD]) }} · {{ __('loyalty.owner.cycle', ['n' => $summary['cycle']]) }}</dd></div>
                <div><dt>{{ __('loyalty.owner.devices') }}</dt><dd>{{ $devices }}</dd></div>
            </dl>

            <h2 class="section-title mt-10 mb-4">{{ __('loyalty.owner.visits') }}</h2>
            @if ($visits->isEmpty())
                <x-admin.empty :title="__('loyalty.owner.no_visits')" />
            @else
                <ul class="strips" role="list" data-cards>
                    @foreach ($visits as $v)
                        <li class="strip">
                            <div class="strip__main"><p class="strip__title">{{ fmt_date($v->visited_at, true, $business->timezone) }}</p>
                                @if ($v->signals)<p class="strip__sub">{{ __('loyalty.owner.signals') }}: {{ collect($v->signals)->map(fn ($s) => __('loyalty.owner.flag_type.'.$s))->join(', ') }}</p>@endif</div>
                            <span class="strip__time">{{ $v->visit_no }} / {{ \App\Models\LoyaltyCustomer::VISITS_PER_REWARD }} · {{ __('loyalty.owner.cycle', ['n' => $v->cycle_no]) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            <h2 class="section-title mt-10 mb-4">{{ __('loyalty.owner.rewards') }}</h2>
            @if ($rewards->isEmpty())
                <x-admin.empty :title="__('loyalty.owner.no_rewards')" />
            @else
                <ul class="strips" role="list" data-cards>
                    @foreach ($rewards as $r)
                        <li class="strip">
                            <div class="strip__main"><p class="strip__title">{{ $r->prize?->label ?? __('loyalty.owner.reward_status.'.$r->status) }}</p><p class="strip__sub">{{ __('loyalty.owner.cycle', ['n' => $r->cycle_no]) }}</p></div>
                            <span class="strip__time">@if ($r->code)<span dir="ltr" class="num">{{ $r->code->code }}</span> · @endif{{ $r->prize?->is_no_prize ? __('loyalty.owner.no_prize') : __('loyalty.owner.reward_status.'.$r->status) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <aside class="space-y-6">
            @if (auth()->user()->hasBusinessPermission('customers.reset_pin'))
                <div class="panel">
                    <h2 class="font-semibold text-[16px] mb-2">{{ __('loyalty.owner.reset_pin') }}</h2>
                    <p class="text-[13px] text-mute mb-3">{{ __('loyalty.owner.reset_pin_text') }}</p>
                    <x-admin.action :action="route('dashboard.loyalty.reset-pin', $customer)" :label="__('loyalty.owner.reset_pin')" :confirm="__('loyalty.owner.reset_pin_confirm')" />
                </div>
            @endif
            @if (auth()->user()->hasBusinessPermission('fraud.review'))
                <div class="panel">
                    <h2 class="font-semibold text-[16px] mb-2">{{ __('loyalty.owner.access') }}</h2>
                    @if ($customer->status === 'blocked')
                        <x-admin.action :action="route('dashboard.loyalty.block', $customer)" :label="__('loyalty.owner.unblock')"><input type="hidden" name="blocked" value="0"></x-admin.action>
                    @else
                        <x-admin.action :action="route('dashboard.loyalty.block', $customer)" :label="__('loyalty.owner.block')" :confirm="__('loyalty.owner.block_confirm')" danger><input type="hidden" name="blocked" value="1"></x-admin.action>
                    @endif
                </div>
            @endif
            @if ($flags->isNotEmpty())
                <div class="panel">
                    <h2 class="font-semibold text-[16px] mb-2">{{ __('loyalty.owner.nav.review') }}</h2>
                    <ul class="text-[13px] space-y-1">@foreach ($flags as $f)<li>{{ __('loyalty.owner.flag_type.'.$f->type) }} · {{ fmt_date($f->created_at, true, $business->timezone) }} · {{ __('loyalty.owner.flag_status.'.$f->status) }}</li>@endforeach</ul>
                </div>
            @endif
        </aside>
    </div>
</x-layouts.owner>
