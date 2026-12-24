<x-layouts.owner :title="__('owner.nav_staff')" :purpose="__('owner.staff_purpose')">
    <x-slot:actions><a href="{{ route('dashboard.staff.create') }}" class="btn">{{ __('owner.add_staff') }}</a></x-slot:actions>

    @if ($staff->isEmpty())
        <x-admin.empty :title="__('owner.no_staff')" :text="__('owner.no_staff_text')" />
    @else
        <x-cards>
            @foreach ($staff as $m)
                <x-item :title="$m->name" as="h2" :mark="$m->name" class="item--person" :href="route('dashboard.staff.edit', $m)" :sub="$m->email">
                    <x-slot:status><x-admin.status :value="$m->status->value" /></x-slot:status>
                    @if ($m->must_set_password)<p class="item__note">{{ __('admin.password_not_set') }}</p>@endif
                    <div>
                        <p class="item__label">{{ __('owner.permissions') }}</p>
                        @if ($m->permissions->isEmpty())<p class="item__text">—</p>
                        @else<ul class="tags" role="list">@foreach ($m->permissions as $p)<li>{{ app()->getLocale() === 'ar' ? $p->label_ar : $p->label_en }}</li>@endforeach</ul>@endif
                    </div>
                    <x-slot:actions><a href="{{ route('dashboard.staff.edit', $m) }}" class="btn btn-quiet btn-sm">{{ __('admin.edit') }}<span class="sr-only"> — {{ $m->name }}</span></a></x-slot:actions>
                </x-item>
            @endforeach
        </x-cards>
    @endif
</x-layouts.owner>
