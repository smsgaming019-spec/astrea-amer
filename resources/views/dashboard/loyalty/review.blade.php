<x-layouts.owner :title="__('loyalty.owner.nav.review')" :purpose="__('loyalty.owner.review_purpose')">
    @include('dashboard.loyalty._nav')
    <x-pill-tabs :label="__('loyalty.owner.nav.review')" :tabs="array_map(fn ($s) => [__('loyalty.owner.flag_status.'.$s), route('dashboard.loyalty.review', ['status' => $s]), $status === $s], ['open', 'dismissed', 'confirmed'])" />
    @if ($flags->isEmpty())
        <x-admin.empty :title="__('loyalty.owner.no_flags')" :text="__('loyalty.owner.no_flags_text')" />
    @else
        <x-cards>
            @foreach ($flags as $f)
                <x-item :title="__('loyalty.owner.flag_type.'.$f->type)" as="h2" :facts="[__('loyalty.owner.when') => fmt_date($f->created_at, true, $business->timezone)]">
                    <p class="item__text">{{ __('loyalty.owner.flag_help.'.$f->type) }}</p>
                    @if ($f->customer)<p class="item__text">{{ __('loyalty.owner.name') }}: <a href="{{ route('dashboard.loyalty.customer', $f->customer) }}">{{ $f->customer->name }}</a></p>@endif
                    <x-slot:status><span @class(['status', 'status-alert' => $f->status === 'open', 'status-off' => $f->status !== 'open'])>{{ __('loyalty.owner.flag_status.'.$f->status) }}</span></x-slot:status>
                    @if ($f->status === 'open')
                        <x-slot:actions>
                            <x-admin.action :action="route('dashboard.loyalty.review.decide', $f)" :label="__('loyalty.owner.dismiss')"><input type="hidden" name="decision" value="dismissed"></x-admin.action>
                            @if ($f->customer)
                                <x-admin.action :action="route('dashboard.loyalty.review.decide', $f)" :label="__('loyalty.owner.confirm_block')" :confirm="__('loyalty.owner.block_confirm')" danger><input type="hidden" name="decision" value="confirmed"><input type="hidden" name="block" value="1"></x-admin.action>
                            @endif
                        </x-slot:actions>
                    @endif
                </x-item>
            @endforeach
        </x-cards>
        <div class="mt-6">{{ $flags->links() }}</div>
    @endif
</x-layouts.owner>
