<x-dynamic-component :component="$admin ? 'layouts.admin' : 'layouts.owner'" :title="$item->exists ? $item->label : __('menu.add_item')" :purpose="__('menu.item_purpose')">
    <form method="POST" action="{{ $item->exists ? $r('menu.item.update', ['item' => $item->id]) : $r('menu.item.store') }}" enctype="multipart/form-data" class="max-w-2xl" novalidate>
        @csrf
        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="name_en" :label="__('marketing.name_en')" :value="$item->name_en" maxlength="80" />
            <x-admin.field name="name_ar" :label="__('marketing.name_ar')" :value="$item->name_ar" maxlength="80" dir="rtl" />
            <x-admin.field name="menu_category_id" :label="__('menu.category')" :value="$item->menu_category_id" :options="$categories->mapWithKeys(fn ($c) => [$c->id => $c->label])->all()" required />
            <x-admin.field name="price" :label="__('menu.price', ['cur' => $business->currency])" :value="$item->price" inputmode="decimal" dir="ltr" :hint="__('menu.price_hint')" />
        </div>
        <x-admin.field name="description_en" type="textarea" :label="__('marketing.description_en')" :value="$item->description_en" maxlength="300" />
        <x-admin.field name="description_ar" type="textarea" :label="__('marketing.description_ar')" :value="$item->description_ar" maxlength="300" dir="rtl" />
        <div class="field">
            <label for="image">{{ __('marketing.image') }}</label>
            @if ($item->media)
                <img src="{{ route('media.show', $item->media->uuid) }}" alt="" class="w-28 aspect-square object-cover rounded-[var(--radius-s)] mb-2">
                <input type="hidden" name="remove_image" value="0">
                <label class="flex gap-2 items-center text-[13px] mb-2 font-normal"><input type="checkbox" name="remove_image" value="1"> {{ __('marketing.remove_image') }}</label>
            @endif
            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="text-[13px] max-w-full">
            <p class="hint">{{ __('marketing.image_hint') }}</p>
            @error('image')<p class="error">{{ $message }}</p>@enderror
        </div>
        <input type="hidden" name="is_available" value="0">
        <label class="flex gap-2 items-center mt-5 text-[14px]"><input type="checkbox" name="is_available" value="1" @checked(old('is_available', $item->is_available))> {{ __('menu.available') }}</label>
        <div class="flex flex-wrap gap-3 mt-8"><button class="btn">{{ __('menu.save_item') }}</button><a href="{{ $r('menu.index') }}" class="btn btn-quiet">{{ __('marketing.back') }}</a></div>
    </form>
    @if ($item->exists)
        <div class="mt-12 pt-6 border-t border-rule">
            <x-admin.action :action="$r('menu.item.destroy', ['item' => $item->id])" method="DELETE" :label="__('menu.delete_item')" :confirm="__('menu.delete_item_confirm')" danger />
        </div>
    @endif
</x-dynamic-component>
