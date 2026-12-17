<x-layouts.owner :title="__('loyalty.owner.nav.settings')" :purpose="__('loyalty.owner.settings_purpose')">
    @include('dashboard.loyalty._nav')
    <form method="POST" action="{{ route('dashboard.loyalty.settings.save') }}" class="max-w-xl">
        @csrf @method('PUT')
        <fieldset class="mb-6">
            <legend class="section-label mb-3">{{ __('loyalty.owner.strictness_label') }}</legend>
            @foreach (\App\Models\LoyaltySetting::STRICTNESS as $level)
                <label class="flex gap-3 py-2 text-[14px]"><input type="radio" name="strictness" value="{{ $level }}" @checked(old('strictness', $settings->strictness) === $level)>
                    <span><strong>{{ __('loyalty.owner.strictness.'.$level) }}</strong><span class="block text-mute text-[13px]">{{ __('loyalty.owner.strictness_help.'.$level) }}</span></span></label>
            @endforeach
        </fieldset>
        <x-admin.field name="token_ttl_seconds" type="number" :label="__('loyalty.owner.ttl')" :value="$settings->token_ttl_seconds" min="30" max="60" required :hint="__('loyalty.owner.ttl_hint')" />
        <x-admin.field name="pin_lock_minutes" type="number" :label="__('loyalty.owner.lock_minutes')" :value="$settings->pin_lock_minutes" min="1" max="60" required />
        <x-admin.field name="max_accounts_per_device" type="number" :label="__('loyalty.owner.max_accounts')" :value="$settings->max_accounts_per_device" min="1" max="10" required :hint="__('loyalty.owner.max_accounts_hint')" />
        <fieldset class="mt-6">
            <legend class="section-label mb-3">{{ __('loyalty.owner.location') }}</legend>
            <input type="hidden" name="location_check" value="0">
            <label class="flex gap-3 text-[14px] mb-3"><input type="checkbox" name="location_check" value="1" @checked(old('location_check', $settings->location_check))> {{ __('loyalty.owner.location_on') }}</label>
            <div class="grid sm:grid-cols-3 gap-x-4">
                <x-admin.field name="latitude" :label="__('loyalty.owner.latitude')" :value="$settings->latitude" inputmode="decimal" dir="ltr" />
                <x-admin.field name="longitude" :label="__('loyalty.owner.longitude')" :value="$settings->longitude" inputmode="decimal" dir="ltr" />
                <x-admin.field name="radius_m" type="number" :label="__('loyalty.owner.radius')" :value="$settings->radius_m" min="30" max="5000" required />
            </div>
            <p class="hint">{{ __('loyalty.owner.location_hint') }}</p>
        </fieldset>
        <button type="submit" class="btn mt-6">{{ __('loyalty.owner.save_settings') }}</button>
    </form>
</x-layouts.owner>
