@php $tz = $business->timezone; $M = \App\Services\Marketing\MarketingService::class; @endphp
<x-layouts.owner :title="$offer->exists ? $offer->label : __('marketing.offer_new')" :purpose="__('marketing.offer_form_purpose', ['tz' => $tz])">
    @include('dashboard.marketing._nav')
    @if ($controlled)
        <div class="border-s-2 border-signal ps-4 py-2 text-[14px] mb-6">{{ __('marketing.controlled_note', ['name' => $controlled]) }}</div>
    @endif
    <form method="POST" action="{{ $offer->exists ? route('dashboard.marketing.offers.update', $offer) : route('dashboard.marketing.offers.store') }}" enctype="multipart/form-data" class="max-w-2xl" novalidate>
        @csrf
        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="name_en" :label="__('marketing.name_en')" :value="$offer->name_en" maxlength="80" />
            <x-admin.field name="name_ar" :label="__('marketing.name_ar')" :value="$offer->name_ar" maxlength="80" dir="rtl" />
            <x-admin.field name="old_price" :label="__('marketing.old_price', ['cur' => $business->currency])" :value="$offer->old_price" inputmode="decimal" :hint="__('marketing.old_price_hint')" />
            <x-admin.field name="new_price" :label="__('marketing.new_price', ['cur' => $business->currency])" :value="$offer->new_price" inputmode="decimal" />
            <x-admin.field name="starts_at" type="datetime-local" :label="__('marketing.starts_at')" :value="$M::toLocal($offer->starts_at, $tz)" :hint="__('marketing.empty_now')" />
            <x-admin.field name="ends_at" type="datetime-local" :label="__('marketing.ends_at')" :value="$M::toLocal($offer->ends_at, $tz)" :hint="__('marketing.empty_no_end')" />
            <x-admin.field name="sort" type="number" :label="__('marketing.sort')" :value="$offer->sort ?? 0" min="0" max="999" :hint="__('marketing.sort_hint')" />
        </div>
        <div class="field">
            <label for="image">{{ __('marketing.image') }}</label>
            @if ($offer->media)
                <img src="{{ route('media.show', $offer->media->uuid) }}" alt="" class="w-40 aspect-[4/3] object-cover border border-rule mb-2">
                <input type="hidden" name="remove_image" value="0">
                <label class="flex gap-2 items-center text-[13px] mb-2 font-normal"><input type="checkbox" name="remove_image" value="1"> {{ __('marketing.remove_image') }}</label>
            @endif
            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="text-[13px]">
            <p class="hint">{{ __('marketing.image_hint') }}</p>
            @error('image')<p class="error">{{ $message }}</p>@enderror
        </div>
        <input type="hidden" name="is_active" value="0">
        <label class="flex gap-2 items-center mt-5 text-[14px]"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $offer->is_active))> {{ __('marketing.offer_active') }}</label>
        <div class="flex flex-wrap gap-3 mt-8"><button type="submit" class="btn">{{ __('marketing.save') }}</button><a href="{{ route('dashboard.marketing.offers') }}" class="btn btn-quiet">{{ __('marketing.back') }}</a></div>
    </form>
    @if ($offer->exists)
        <div class="mt-12 pt-6 border-t border-rule">
            <x-admin.action :action="route('dashboard.marketing.offers.destroy', $offer)" method="DELETE" :label="__('marketing.delete_offer')" :confirm="__('marketing.delete_offer_confirm')" danger />
        </div>
    @endif
</x-layouts.owner>
