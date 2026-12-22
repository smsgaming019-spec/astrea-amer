{{--
    Step 1 — Business information. Used by "Edit website" (saves to the business) and by
    "+ Add New Website" (creates the business and its owner account). The slug is Super Admin-only; the time
    zone is always Lebanon (owner decision 2026-12-23), so it has no field.
--}}
@php
    $b = $business ?? null;
    $editable = $admin || ($canInfo ?? false);
    $base = rtrim(route('page.show', 'x'), 'x');
@endphp
<form method="POST" action="{{ $creating ? route('admin.websites.store') : $r('info') }}" data-editor-form="info" novalidate class="mt-6">
    @csrf
    @unless ($creating) @method('PUT') @endunless
    <fieldset @disabled(! $editable) class="contents">
        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="name_en" :label="__('website.info.name')" :hint="__('website.info.name_hint')" :value="$b?->name_en" required maxlength="120" />
            <x-admin.field name="category" :label="__('website.info.category')" :value="$b?->category" maxlength="60" :hint="__('website.info.category_hint')" />
            <x-admin.field name="default_locale" :label="__('website.info.language')" :value="$b?->default_locale ?? 'ar'" :options="['ar' => 'العربية', 'en' => 'English']" />
        </div>

        @if ($admin)
            <div class="grid sm:grid-cols-2 gap-x-6">
                <div class="field">
                    <label for="f_slug">{{ __('website.info.slug') }} <span class="text-signal" aria-hidden="true">*</span></label>
                    <input id="f_slug" name="slug" class="input" value="{{ old('slug', $b?->slug) }}" required minlength="3" maxlength="60" pattern="[a-z0-9]+(-[a-z0-9]+)*" dir="ltr" data-slug-input aria-describedby="f_slug_hint">
                    <p class="hint" id="f_slug_hint">{{ __('website.info.slug_hint') }} <span class="font-mono break-all" dir="ltr" data-slug-preview data-base="{{ $base }}">{{ $base }}{{ old('slug', $b?->slug) }}</span></p>
                    @error('slug')<p class="error">{{ $message }}</p>@enderror
                </div>
                @if ($creating)
                    <x-admin.field name="currency" :label="__('website.info.currency')" value="USD" required :options="['USD' => __('website.info.currency_usd'), 'LBP' => __('website.info.currency_lbp')]" />
                @endif
            </div>
        @else
            <dl class="editor-facts">
                <div><dt>{{ __('website.info.url') }}</dt><dd><a href="{{ route('page.show', $b->slug) }}" target="_blank" rel="noopener" dir="ltr" class="break-all">{{ route('page.show', $b->slug) }}</a></dd></div>
            </dl>
            <p class="hint">{{ __('website.info.admin_only') }}</p>
        @endif

        <div class="grid sm:grid-cols-2 gap-x-6 mt-2">
            <x-admin.field name="contact_phone" :label="__('website.info.phone')" :value="$b?->contact_phone" maxlength="32" dir="ltr" type="tel" />
            <x-admin.field name="whatsapp" :label="__('website.info.whatsapp')" :value="$b?->whatsapp" maxlength="32" dir="ltr" type="tel" :hint="__('website.info.whatsapp_hint')" />
            <x-admin.field name="contact_email" :label="__('website.info.email')" :value="$b?->contact_email" type="email" maxlength="255" dir="ltr" />
            <x-admin.field name="address" :label="__('website.info.address')" :value="$b?->address" maxlength="255" list="lb-areas" autocomplete="off" :placeholder="__('website.info.address_placeholder')" :hint="__('website.info.address_hint')" />
            <datalist id="lb-areas">@foreach (\App\Support\LebanonAreas::names(app()->getLocale()) as $area)<option value="{{ $area }}"></option>@endforeach</datalist>
            <x-admin.field name="maps_url" :label="__('website.info.maps')" :value="$b?->maps_url" type="url" maxlength="500" dir="ltr" :hint="__('website.info.maps_hint')" />
        </div>
        {{-- One short description, shown in both languages (owner decision 2026-12-23). --}}
        <x-admin.field name="description_en" :label="__('website.info.description')" :value="$b?->description_en ?: $b?->description_ar" type="textarea" dir="auto" maxlength="1000" :hint="__('website.info.description_hint')" />

        @if ($creating)
            <h3 class="section-label mt-8">{{ __('website.info.owner') }}</h3>
            <p class="hint">{{ __('website.info.owner_hint') }}</p>
            <div class="grid sm:grid-cols-2 gap-x-6 mt-3">
                <x-admin.field name="owner_name" :label="__('website.info.owner_name')" maxlength="120" />
                <x-admin.field name="owner_email" :label="__('website.info.owner_email')" type="email" maxlength="255" dir="ltr" autocomplete="off" />
                <div class="field">
                    <label for="f_owner_password">{{ __('website.info.owner_password') }}</label>
                    <div class="pw-field">
                        <input id="f_owner_password" type="password" name="owner_password" class="input" autocomplete="new-password" dir="ltr" aria-describedby="f_owner_password_hint" data-pw-input>
                        <button type="button" class="pw-toggle" data-pw-toggle aria-controls="f_owner_password" aria-pressed="false" data-show="{{ __('website.info.pw_show') }}" data-hide="{{ __('website.info.pw_hide') }}">{{ __('website.info.pw_show') }}</button>
                    </div>
                    <p class="hint" id="f_owner_password_hint">{{ __('website.info.owner_password_hint') }}</p>
                    @error('owner_password')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>
        @endif
    </fieldset>

    @if ($editable)
        <div class="mt-4 flex flex-wrap gap-3 items-center">
            <button type="submit" class="btn">{{ $creating ? __('website.info.create') : __('website.info.save') }}</button>
            @if ($creating)<span class="text-[13px] text-mute">{{ __('website.info.create_hint') }}</span>@endif
        </div>
    @endif
</form>

@unless ($creating)
    {{-- Logo and owner(s) --}}
    <div class="grid sm:grid-cols-2 gap-8 mt-10">
        <div>
            <h3 class="section-label">{{ __('website.info.logo') }}</h3>
            @php $logo = $draft->settings['logo'] ?? null; @endphp
            <div class="editor-logo mt-3" data-logo-box>
                @if ($logo)<img src="{{ route('media.show', $logo) }}" alt="" data-logo-img>@else<span class="text-[12px] text-mute" data-logo-img>{{ __('page.no_image') }}</span>@endif
            </div>
            <form method="POST" action="{{ $r('logo') }}" enctype="multipart/form-data" data-editor-form="logo" data-autosubmit class="mt-3">
                @csrf
                <label class="sr-only" for="logo-file">{{ __('page.choose_file') }}</label>
                <input id="logo-file" type="file" name="file" accept="image/jpeg,image/png,image/webp" class="text-[12px] max-w-full">
                <noscript><button type="submit" class="btn btn-quiet mt-2">{{ __('page.upload') }}</button></noscript>
            </form>
            <p class="hint">{{ __('page.image_hint_logo') }}</p>
        </div>
        <div>
            <h3 class="section-label">{{ __('website.info.owner') }}</h3>
            @forelse ($owners as $owner)
                <p class="mt-3 text-[14px]">{{ $owner->name }} · <span dir="ltr">{{ $owner->email }}</span></p>
            @empty
                <p class="mt-3 text-[14px] text-mute">{{ __('website.info.no_owner') }}</p>
                @if ($admin)<a href="{{ route('admin.accounts.create', ['business' => $business->id]) }}" class="text-[13px]">{{ __('website.info.add_owner') }}</a>@endif
            @endforelse
            <p class="hint">{{ __('website.info.owner_note') }}</p>
        </div>
    </div>
@endunless
