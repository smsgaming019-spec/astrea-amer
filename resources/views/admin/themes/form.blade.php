@php $tk = $theme->tokens ?? []; $c = $tk['colors'] ?? []; @endphp
<x-layouts.admin :title="$theme->exists ? $theme->label : __('marketing.admin.new')" :purpose="__('marketing.admin.form_purpose')">
    <form method="POST" action="{{ $theme->exists ? route('admin.themes.update', $theme) : route('admin.themes.store') }}" class="max-w-xl" novalidate>
        @csrf @if ($theme->exists) @method('PUT') @endif
        @unless ($theme->exists)
            <x-admin.field name="key" :label="__('marketing.admin.key')" required maxlength="50" dir="ltr" :hint="__('marketing.admin.key_hint')" />
        @endunless
        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="name_en" :label="__('marketing.name_en')" :value="$theme->name_en" required maxlength="120" />
            <x-admin.field name="name_ar" :label="__('marketing.name_ar')" :value="$theme->name_ar" required maxlength="120" dir="rtl" />
        </div>
        <div class="grid grid-cols-3 gap-x-6">
            <x-admin.field name="colors[background]" type="color" :label="__('page.color_background')" :value="$c['background'] ?? '#ffffff'" />
            <x-admin.field name="colors[text]" type="color" :label="__('page.color_text')" :value="$c['text'] ?? '#231f20'" />
            <x-admin.field name="colors[accent]" type="color" :label="__('page.color_accent')" :value="$c['accent'] ?? '#8a6a32'" />
        </div>
        <p class="hint">{{ __('page.colors_hint') }}</p>
        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="font" :label="__('marketing.admin.font_label')" :value="$tk['font'] ?? 'sans'" :options="collect(\Database\Seeders\ThemeSeeder::FONTS)->mapWithKeys(fn ($f) => [$f => __('marketing.admin.font.'.$f)])->all()" />
            <x-admin.field name="links" :label="__('marketing.admin.links_label')" :value="$tk['links'] ?? 'card'" :options="collect(\Database\Seeders\ThemeSeeder::LINK_STYLES)->mapWithKeys(fn ($f) => [$f => __('marketing.admin.links.'.$f)])->all()" />
        </div>
        <input type="hidden" name="is_active" value="0">
        <label class="flex gap-2 items-center mt-5 text-[14px]"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $theme->is_active)) @disabled($theme->key === 'astrea-base')> {{ __('marketing.admin.active_label') }}</label>
        @if ($theme->key === 'astrea-base')<p class="hint">{{ __('marketing.admin.base_always') }}</p><input type="hidden" name="is_active" value="1">@endif
        <div class="flex gap-3 mt-8"><button type="submit" class="btn">{{ __('marketing.save') }}</button><a href="{{ route('admin.themes.index') }}" class="btn btn-quiet">{{ __('marketing.back') }}</a></div>
    </form>
</x-layouts.admin>
