<x-layouts.admin :title="__('admin.edit_bundle')" :purpose="__('admin.edit_bundle_purpose')">
    <form method="POST" action="{{ route('admin.bundles.update', $bundle) }}" class="max-w-2xl" novalidate>
        @csrf @method('PUT')
        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="name_en" :label="__('admin.name_en')" :value="$bundle->name_en" required />
            <x-admin.field name="name_ar" :label="__('admin.name_ar')" :value="$bundle->name_ar" required dir="rtl" />
        </div>
        <x-admin.field name="description_en" type="textarea" :label="__('admin.description_en')" :value="$bundle->description_en" :hint="__('admin.description_hint')" />
        <x-admin.field name="description_ar" type="textarea" :label="__('admin.description_ar')" :value="$bundle->description_ar" dir="rtl" />

        <label class="flex gap-2 items-center mt-6 text-[13px]"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $bundle->is_active))> {{ __('admin.bundle_active') }}</label>
        <p class="hint">{{ __('admin.bundle_active_hint') }}</p>

        <fieldset class="mt-8">
            <legend class="section-label">{{ __('admin.bundle_contents') }}</legend>
            <p class="hint mb-2">{{ __('admin.bundle_contents_hint') }}</p>
            @php $current = collect(old('features', $bundle->features->pluck('id')->all()))->map(fn ($v) => (int) $v)->all(); @endphp
            @foreach ($features as $f)
                <label class="flex gap-2 items-center py-0.5 text-[13px]"><input type="checkbox" name="features[]" value="{{ $f->id }}" @checked(in_array($f->id, $current, true))> {{ $f->name_en }} <span class="text-mute">· {{ $f->name_ar }}</span></label>
            @endforeach
        </fieldset>

        <div class="mt-8 flex gap-3">
            <button type="submit" class="btn">{{ __('admin.save') }}</button>
            <a href="{{ route('admin.bundles.index') }}" class="btn btn-quiet">{{ __('admin.cancel') }}</a>
        </div>
    </form>
</x-layouts.admin>
