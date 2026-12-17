<x-layouts.owner :title="__('loyalty.owner.nav.review')" :purpose="__('loyalty.owner.review_purpose')">
    @include('dashboard.loyalty._nav')
    <p class="flex gap-4 text-[13px] mb-6">
        @foreach (['open', 'dismissed', 'confirmed'] as $s)
            <a href="{{ route('dashboard.loyalty.review', ['status' => $s]) }}" @class(['font-semibold no-underline' => $status === $s])>{{ __('loyalty.owner.flag_status.'.$s) }}</a>
        @endforeach
    </p>
    @if ($flags->isEmpty())
        <x-admin.empty :title="__('loyalty.owner.no_flags')" :text="__('loyalty.owner.no_flags_text')" />
    @else
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('loyalty.owner.when') }}</th><th>{{ __('loyalty.owner.signal') }}</th><th>{{ __('loyalty.owner.name') }}</th><th></th></tr></thead>
            <tbody>@foreach ($flags as $f)
                <tr>
                    <td>{{ fmt_date($f->created_at, true, $business->timezone) }}</td>
                    <td>{{ __('loyalty.owner.flag_type.'.$f->type) }}<span class="block text-[12px] text-mute">{{ __('loyalty.owner.flag_help.'.$f->type) }}</span></td>
                    <td>@if ($f->customer)<a href="{{ route('dashboard.loyalty.customer', $f->customer) }}">{{ $f->customer->name }}</a>@else — @endif</td>
                    <td>
                        @if ($f->status === 'open')
                            <div class="flex flex-wrap gap-2">
                                <x-admin.action :action="route('dashboard.loyalty.review.decide', $f)" :label="__('loyalty.owner.dismiss')"><input type="hidden" name="decision" value="dismissed"></x-admin.action>
                                @if ($f->customer)
                                    <x-admin.action :action="route('dashboard.loyalty.review.decide', $f)" :label="__('loyalty.owner.confirm_block')" :confirm="__('loyalty.owner.block_confirm')" danger><input type="hidden" name="decision" value="confirmed"><input type="hidden" name="block" value="1"></x-admin.action>
                                @endif
                            </div>
                        @else
                            <span class="text-mute text-[13px]">{{ __('loyalty.owner.flag_status.'.$f->status) }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach</tbody>
        </table></div>
        <div class="mt-6">{{ $flags->links() }}</div>
    @endif
</x-layouts.owner>
