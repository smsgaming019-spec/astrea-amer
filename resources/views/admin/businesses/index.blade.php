<x-layouts.admin :title="__('admin.businesses')" :purpose="__('admin.businesses_purpose')">
    <x-slot:actions><a href="{{ route('admin.businesses.create') }}" class="btn">{{ __('admin.new_business') }}</a></x-slot:actions>

    <form method="GET" class="flex flex-wrap gap-3 items-end mb-6">
        <x-admin.field name="q" :label="__('admin.search')" :value="$q" class="py-1.5" />
        <x-admin.field name="status" :label="__('admin.status_label')" :value="$status" :options="['' => __('admin.all'), 'active' => __('admin.status.active'), 'suspended' => __('admin.status.suspended'), 'archived' => __('admin.status.archived')]" class="py-1.5" />
        <button type="submit" class="btn btn-quiet">{{ __('admin.filter') }}</button>
    </form>

    @if ($businesses->isEmpty())
        <x-admin.empty :title="$q || $status ? __('admin.no_results') : __('admin.no_businesses')" :text="$q || $status ? null : __('admin.no_businesses_text')" />
    @else
        <table class="table">
            <thead><tr><th>{{ __('admin.name') }}</th><th>{{ __('admin.page_path') }}</th><th>{{ __('admin.category') }}</th><th>{{ __('admin.status_label') }}</th><th class="num">{{ __('admin.accounts') }}</th><th>{{ __('admin.created') }}</th></tr></thead>
            <tbody>
            @foreach ($businesses as $b)
                <tr>
                    <td><a href="{{ route('admin.businesses.show', $b) }}" class="font-medium">{{ $b->name_en }}</a>@if($b->name_ar)<span class="block text-mute" dir="rtl">{{ $b->name_ar }}</span>@endif</td>
                    <td><code>/{{ $b->slug }}</code></td>
                    <td>{{ $b->category ?: '—' }}</td>
                    <td><x-admin.status :value="$b->status->value" /></td>
                    <td class="num">{{ $b->users_count }}</td>
                    <td class="text-mute">{{ fmt_date($b->created_at) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-6">{{ $businesses->links() }}</div>
    @endif
</x-layouts.admin>
