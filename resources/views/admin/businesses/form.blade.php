@php $editing = $business->exists; @endphp
<x-layouts.admin :title="$editing ? __('admin.edit_business') : __('admin.new_business')" :purpose="$editing ? __('admin.edit_business_purpose') : __('admin.new_business_purpose')">
    <form method="POST" action="{{ $editing ? route('admin.businesses.update', $business) : route('admin.businesses.store') }}" class="max-w-2xl" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="name_en" :label="__('admin.name_en')" :value="$business->name_en" required />
            <x-admin.field name="name_ar" :label="__('admin.name_ar')" :value="$business->name_ar" dir="rtl" />
        </div>
        <x-admin.field name="slug" :label="__('admin.page_path')" :value="$business->slug" required :hint="__('admin.slug_hint', ['domain' => config('astrea.public_domain')])" pattern="[a-z0-9\-]+" />
        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="category" :label="__('admin.category')" :value="$business->category" :hint="__('admin.category_hint')" />
            <x-admin.field name="timezone" :label="__('admin.timezone')" :value="$business->timezone" required :options="array_combine(timezone_identifiers_list(), timezone_identifiers_list())" :hint="__('admin.timezone_hint')" />
            <x-admin.field name="default_locale" :label="__('admin.default_language')" :value="$business->default_locale" required :options="['en' => 'English', 'ar' => 'العربية']" />
            <x-admin.field name="currency" :label="__('admin.currency')" :value="$business->currency" required maxlength="3" :hint="__('admin.currency_hint')" />
            <x-admin.field name="contact_phone" :label="__('admin.phone')" :value="$business->contact_phone" type="tel" />
            <x-admin.field name="contact_email" :label="__('admin.email')" :value="$business->contact_email" type="email" />
        </div>
        <x-admin.field name="address" :label="__('admin.address')" :value="$business->address" />

        <div class="mt-8 flex gap-3">
            <button type="submit" class="btn">{{ $editing ? __('admin.save') : __('admin.create_business') }}</button>
            <a href="{{ $editing ? route('admin.businesses.show', $business) : route('admin.businesses.index') }}" class="btn btn-quiet">{{ __('admin.cancel') }}</a>
        </div>
        @unless ($editing)<p class="hint mt-4">{{ __('admin.new_business_locked_note') }}</p>@endunless
    </form>
</x-layouts.admin>
