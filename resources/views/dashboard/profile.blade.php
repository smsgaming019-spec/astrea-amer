<x-layouts.owner :title="__('owner.nav_profile')" :purpose="__('owner.profile_purpose')">
    <form method="POST" action="{{ route('dashboard.profile.update') }}" class="max-w-2xl" novalidate>
        @csrf @method('PUT')
        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="name_en" :label="__('admin.name_en')" :value="$business->name_en" required />
            <x-admin.field name="name_ar" :label="__('admin.name_ar')" :value="$business->name_ar" dir="rtl" />
            <x-admin.field name="category" :label="__('admin.category')" :value="$business->category" :hint="__('admin.category_hint')" />
            <x-admin.field name="default_locale" :label="__('owner.page_language')" :value="$business->default_locale" required :options="['en' => 'English', 'ar' => 'العربية']" :hint="__('owner.page_language_hint')" />
            <x-admin.field name="contact_phone" :label="__('admin.phone')" :value="$business->contact_phone" type="tel" />
            <x-admin.field name="contact_email" :label="__('admin.email')" :value="$business->contact_email" type="email" />
        </div>
        <x-admin.field name="address" :label="__('admin.address')" :value="$business->address" />

        <div class="mt-8"><x-admin.dl :items="[__('admin.page_path') => route('page.show', $business->slug), __('admin.timezone') => $business->timezone, __('admin.currency') => $business->currency]" /></div>
        <p class="hint mt-2">{{ __('owner.fixed_fields_note') }}</p>

        <button type="submit" class="btn mt-8">{{ __('admin.save') }}</button>
    </form>
</x-layouts.owner>
