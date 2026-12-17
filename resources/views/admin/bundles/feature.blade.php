<x-layouts.admin :title="__('admin.edit_feature')" :purpose="__('admin.edit_feature_purpose')">
    <form method="POST" action="{{ route('admin.features.update', $feature) }}" class="max-w-2xl" novalidate>
        @csrf @method('PUT')
        <p class="text-[13px] text-mute mb-4"><code>{{ $feature->key }}</code> · {{ $feature->is_core ? __('admin.core_feature') : __('admin.optional_feature') }}</p>
        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="name_en" :label="__('admin.name_en')" :value="$feature->name_en" required />
            <x-admin.field name="name_ar" :label="__('admin.name_ar')" :value="$feature->name_ar" required dir="rtl" />
        </div>
        <x-admin.field name="description_en" type="textarea" :label="__('admin.description_en')" :value="$feature->description_en" :hint="__('admin.feature_description_hint')" />
        <x-admin.field name="description_ar" type="textarea" :label="__('admin.description_ar')" :value="$feature->description_ar" dir="rtl" />
        <div class="mt-8 flex gap-3">
            <button type="submit" class="btn">{{ __('admin.save') }}</button>
            <a href="{{ route('admin.bundles.index') }}" class="btn btn-quiet">{{ __('admin.cancel') }}</a>
        </div>
    </form>
</x-layouts.admin>
