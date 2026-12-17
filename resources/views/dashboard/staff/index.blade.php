<x-layouts.owner :title="__('owner.nav_staff')" :purpose="__('owner.staff_purpose')">
    <x-slot:actions><a href="{{ route('dashboard.staff.create') }}" class="btn">{{ __('owner.add_staff') }}</a></x-slot:actions>

    @if ($staff->isEmpty())
        <x-admin.empty :title="__('owner.no_staff')" :text="__('owner.no_staff_text')" />
    @else
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('admin.name') }}</th><th>{{ __('admin.email') }}</th><th>{{ __('owner.permissions') }}</th><th>{{ __('admin.status_label') }}</th></tr></thead>
            <tbody>
            @foreach ($staff as $m)
                <tr>
                    <td><a href="{{ route('dashboard.staff.edit', $m) }}" class="font-medium">{{ $m->name }}</a>@if($m->must_set_password)<span class="block text-[12px] text-mute">{{ __('admin.password_not_set') }}</span>@endif</td>
                    <td>{{ $m->email }}</td>
                    <td class="text-[13px]">{{ $m->permissions->isEmpty() ? '—' : $m->permissions->map(fn ($p) => app()->getLocale() === 'ar' ? $p->label_ar : $p->label_en)->join(', ') }}</td>
                    <td><x-admin.status :value="$m->status->value" /></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</x-layouts.owner>
