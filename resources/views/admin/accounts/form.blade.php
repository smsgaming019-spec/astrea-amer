@php $editing = $user->exists; @endphp
<x-layouts.admin :title="$editing ? $user->name : __('admin.new_account')" :purpose="$editing ? __('admin.edit_account_purpose') : __('admin.new_account_purpose')">
    @if (session('setup_url'))
        <div class="border border-ink p-4 mb-8 max-w-2xl">
            <p class="section-label">{{ __('admin.setup_link') }}</p>
            <p class="mt-2 text-[13px]">{{ __('admin.setup_link_explainer') }}</p>
            <input type="text" readonly value="{{ session('setup_url') }}" class="input mt-3 font-mono text-[12px]" onclick="this.select()" aria-label="{{ __('admin.setup_link') }}">
        </div>
    @endif

    <div class="grid lg:grid-cols-[1fr_20rem] gap-12">
        <form method="POST" action="{{ $editing ? route('admin.accounts.update', $user) : route('admin.accounts.store') }}" class="max-w-2xl" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif

            @unless ($editing)
                <x-admin.field name="business_id" :label="__('admin.business')" :value="$selectedBusiness" required :options="['' => __('admin.choose')] + $businesses->pluck('name_en', 'id')->all()" />
                <x-admin.field name="role" :label="__('admin.role_label')" :value="$selectedRole" required :options="['owner' => __('admin.role.owner'), 'staff' => __('admin.role.staff')]" :hint="__('admin.role_hint')" />
            @else
                <x-admin.dl :items="[__('admin.role_label') => __('admin.role.'.$user->role->value), __('admin.business') => $user->business?->label ?? '—', __('admin.status_label') => __('admin.status.'.$user->status->value)]" />
            @endunless

            <x-admin.field name="name" :label="__('admin.name')" :value="$user->name" required />
            <x-admin.field name="email" :label="__('admin.email')" :value="$user->email" type="email" required />
            <x-admin.field name="locale" :label="__('admin.language')" :value="$user->locale" required :options="['en' => 'English', 'ar' => 'العربية']" />

            @if (! $editing || $user->isStaff())
                <fieldset class="mt-8" @if(! $editing) data-staff-only @endif>
                    <legend class="section-label">{{ __('admin.staff_permissions') }}</legend>
                    <p class="hint mb-3">{{ __('admin.staff_permissions_hint') }}</p>
                    @php $current = collect(old('permissions', $granted))->map(fn ($v) => (int) $v)->all(); @endphp
                    @foreach ($permissions->groupBy('group') as $group => $perms)
                        <div class="mt-3">
                            <p class="text-[12px] text-mute">{{ __('admin.perm_group.'.$group) }}</p>
                            @foreach ($perms as $p)
                                <label class="flex gap-2 items-center py-0.5 text-[13px]"><input type="checkbox" name="permissions[]" value="{{ $p->id }}" @checked(in_array($p->id, $current, true))> {{ app()->getLocale() === 'ar' ? $p->label_ar : $p->label_en }}</label>
                            @endforeach
                        </div>
                    @endforeach
                    @error('permissions.*')<p class="error">{{ $message }}</p>@enderror
                </fieldset>
            @endif

            <div class="mt-8 flex gap-3">
                <button type="submit" class="btn">{{ $editing ? __('admin.save') : __('admin.create_account') }}</button>
                <a href="{{ $user->business_id ? route('admin.businesses.show', $user->business_id) : route('admin.accounts.index') }}" class="btn btn-quiet">{{ __('admin.cancel') }}</a>
            </div>
            @unless ($editing)<p class="hint mt-4">{{ __('admin.new_account_note') }}</p>@endunless
        </form>

        @if ($editing && ! $user->isSuperAdmin())
            <aside class="space-y-8">
                <section class="border-t border-ink pt-4">
                    <h2 class="section-label mb-3">{{ __('admin.access') }}</h2>
                    <x-admin.dl :items="[__('admin.last_login') => fmt_date($user->last_login_at, true), __('admin.password') => $user->must_set_password ? __('admin.password_not_set') : __('admin.password_set_on', ['date' => fmt_date($user->password_set_at)]), __('admin.two_factor') => $user->hasConfirmedTwoFactor() ? __('admin.on') : __('admin.off')]" />
                    <div class="mt-5 space-y-3">
                        <x-admin.action :action="route('admin.accounts.setup-link', $user)" :label="__('admin.send_setup_link')" :confirm="__('admin.confirm_setup_link')" />
                        @if ($user->status->value === 'active')
                            <x-admin.action :action="route('admin.accounts.suspend', $user)" :label="__('admin.suspend_account')" :confirm="__('admin.confirm_suspend_account', ['name' => $user->name])" reason danger />
                        @else
                            @if ($user->suspended_reason)<p class="text-[13px]">{{ __('admin.suspended_reason', ['reason' => $user->suspended_reason]) }}</p>@endif
                            <x-admin.action :action="route('admin.accounts.reactivate', $user)" :label="__('admin.reactivate_account')" :confirm="__('admin.confirm_reactivate_account', ['name' => $user->name])" />
                        @endif
                    </div>
                </section>
            </aside>
        @endif
    </div>

    @unless ($editing)
        <script>
            // Show staff permissions only when the role is "staff".
            (function () {
                var role = document.getElementById('f_role'), box = document.querySelector('[data-staff-only]');
                if (!role || !box) return;
                function sync() { box.hidden = role.value !== 'staff'; }
                role.addEventListener('change', sync); sync();
            })();
        </script>
    @endunless
</x-layouts.admin>
