@php $editing = $member->exists; @endphp
<x-layouts.owner :title="$editing ? $member->name : __('owner.add_staff')" :purpose="$editing ? __('owner.staff_edit_purpose') : __('owner.staff_new_purpose')">
    @if (session('setup_url'))
        <div class="border border-ink p-4 mb-8 max-w-2xl">
            <p class="section-label">{{ __('admin.setup_link') }}</p>
            <p class="mt-2 text-[13px] break-all font-mono">{{ session('setup_url') }}</p>
            <p class="hint">{{ __('admin.setup_link_explainer') }}</p>
        </div>
    @endif

    <div class="grid lg:grid-cols-[1fr_18rem] gap-12">
        <form method="POST" action="{{ $editing ? route('dashboard.staff.update', $member) : route('dashboard.staff.store') }}" class="max-w-2xl" novalidate>
            @csrf @if ($editing) @method('PUT') @endif
            <div class="grid sm:grid-cols-2 gap-x-6">
                <x-admin.field name="name" :label="__('admin.name')" :value="$member->name" required />
                <x-admin.field name="email" :label="__('admin.email')" :value="$member->email" type="email" required />
                <x-admin.field name="locale" :label="__('admin.language')" :value="$member->locale" required :options="['en' => 'English', 'ar' => 'العربية']" />
            </div>

            <fieldset class="mt-8">
                <legend class="section-label">{{ __('admin.staff_permissions') }}</legend>
                <p class="hint mb-3">{{ __('owner.permissions_hint') }}</p>
                @foreach ($permissions as $group => $items)
                    <div class="mt-4">
                        <p class="text-[12px] text-mute mb-1">{{ __('admin.perm_group.'.$group) }}</p>
                        @foreach ($items as $p)
                            <label class="flex gap-2 items-center py-1 text-[14px]"><input type="checkbox" name="permissions[]" value="{{ $p->id }}" @checked(in_array($p->id, old('permissions', $current)))> {{ app()->getLocale() === 'ar' ? $p->label_ar : $p->label_en }}</label>
                        @endforeach
                    </div>
                @endforeach
            </fieldset>

            <div class="mt-8 flex gap-3">
                <button type="submit" class="btn">{{ $editing ? __('admin.save') : __('owner.create_staff') }}</button>
                <a href="{{ route('dashboard.staff.index') }}" class="btn btn-quiet">{{ __('admin.cancel') }}</a>
            </div>
            @unless ($editing)<p class="hint mt-4">{{ __('admin.new_account_note') }}</p>@endunless
        </form>

        @if ($editing)
            <aside class="space-y-8">
                <section class="border-t border-ink pt-4">
                    <h2 class="section-label mb-3">{{ __('admin.access') }}</h2>
                    <p class="text-[13px] mb-3"><x-admin.status :value="$member->status->value" /></p>
                    @if ($member->status->value === 'active')
                        <x-admin.action :action="route('dashboard.staff.suspend', $member)" :label="__('owner.suspend_staff')" :confirm="__('owner.confirm_suspend_staff', ['name' => $member->name])" reason danger />
                    @else
                        <x-admin.action :action="route('dashboard.staff.reactivate', $member)" :label="__('owner.reactivate_staff')" :confirm="__('owner.confirm_reactivate_staff', ['name' => $member->name])" />
                    @endif
                </section>
                <section class="border-t border-rule pt-4">
                    <x-admin.action :action="route('dashboard.staff.setup-link', $member)" :label="__('admin.send_setup_link')" :confirm="__('admin.confirm_setup_link')" />
                </section>
            </aside>
        @endif
    </div>
</x-layouts.owner>
