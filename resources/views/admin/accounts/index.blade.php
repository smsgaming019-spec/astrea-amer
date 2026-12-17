<x-layouts.admin :title="__('admin.accounts')" :purpose="__('admin.accounts_purpose')">
    <x-slot:actions><a href="{{ route('admin.accounts.create') }}" class="btn">{{ __('admin.new_account') }}</a></x-slot:actions>

    <form method="GET" class="flex flex-wrap gap-3 items-end mb-6">
        <x-admin.field name="q" :label="__('admin.search')" :value="$q" class="py-1.5" />
        <x-admin.field name="role" :label="__('admin.role_label')" :value="$role" :options="['' => __('admin.all'), 'super_admin' => __('admin.role.super_admin'), 'owner' => __('admin.role.owner'), 'staff' => __('admin.role.staff')]" class="py-1.5" />
        <x-admin.field name="status" :label="__('admin.status_label')" :value="$status" :options="['' => __('admin.all'), 'active' => __('admin.status.active'), 'suspended' => __('admin.status.suspended')]" class="py-1.5" />
        <button type="submit" class="btn btn-quiet">{{ __('admin.filter') }}</button>
    </form>

    @if ($users->isEmpty())
        <x-admin.empty :title="__('admin.no_results')" />
    @else
        <table class="table">
            <thead><tr><th>{{ __('admin.name') }}</th><th>{{ __('admin.role_label') }}</th><th>{{ __('admin.business') }}</th><th>{{ __('admin.status_label') }}</th><th>{{ __('admin.last_login') }}</th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td>@if($u->isSuperAdmin()){{ $u->name }}@else<a href="{{ route('admin.accounts.edit', $u) }}" class="font-medium">{{ $u->name }}</a>@endif<span class="block text-mute">{{ $u->email }}</span></td>
                    <td>{{ __('admin.role.'.$u->role->value) }}</td>
                    <td>@if($u->business)<a href="{{ route('admin.businesses.show', $u->business) }}">{{ $u->business->label }}</a>@else — @endif</td>
                    <td><x-admin.status :value="$u->status->value" />@if($u->must_set_password)<span class="block text-[11px] text-mute mt-1">{{ __('admin.password_not_set') }}</span>@endif</td>
                    <td class="text-mute">{{ fmt_date($u->last_login_at, true) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-6">{{ $users->links() }}</div>
    @endif
</x-layouts.admin>
