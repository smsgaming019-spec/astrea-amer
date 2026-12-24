<x-layouts.admin :title="__('admin.nav_contact')" :purpose="__('admin.contact.purpose')">
    <x-slot:actions><a href="{{ route('site.contact').(app()->getLocale() === 'ar' ? '?lang=ar' : '') }}" target="_blank" rel="noopener" class="btn btn-quiet">{{ __('admin.contact.view') }}</a></x-slot:actions>
    <form method="POST" action="{{ route('admin.contact.update') }}" class="panel max-w-xl" novalidate>
        @csrf @method('PUT')
        <x-admin.field name="email" type="email" :label="__('admin.contact.email')" :value="$contact['email']" maxlength="255" dir="ltr" autocomplete="off" />
        <x-admin.field name="phone" type="tel" :label="__('admin.contact.phone')" :value="$contact['phone']" maxlength="32" dir="ltr" autocomplete="off" :hint="__('admin.contact.phone_hint')" />
        <p class="hint">{{ __('admin.contact.note') }}</p>
        <button type="submit" class="btn mt-6">{{ __('admin.contact.save') }}</button>
    </form>
</x-layouts.admin>
