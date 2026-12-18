@php $filtered = $q !== '' || $status || $sub || $bundleId; @endphp
<x-layouts.admin :title="__('admin.businesses')" :purpose="__('admin.businesses_purpose')">
    <x-slot:actions><a href="{{ route('admin.businesses.create') }}" class="btn">{{ __('admin.new_business') }}</a></x-slot:actions>

    {{-- Search + filters: one row on desktop, stacked on phones. Plain GET, so results can be bookmarked. --}}
    <form method="GET" class="panel-mist grid gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr_auto] items-end mb-6" role="search">
        <div>
            <label for="f-q" class="block text-[12.5px] font-medium mb-1">{{ __('admin.search') }}</label>
            <input id="f-q" name="q" type="search" value="{{ $q }}" placeholder="{{ __('admin.business_search_placeholder') }}" class="input" autofocus>
        </div>
        <div>
            <label for="f-status" class="block text-[12.5px] font-medium mb-1">{{ __('admin.status_label') }}</label>
            <select id="f-status" name="status" class="input">
                <option value="">{{ __('admin.all') }}</option>
                @foreach (['active', 'suspended', 'archived'] as $v)<option value="{{ $v }}" @selected($status === $v)>{{ __('admin.status.'.$v) }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="f-sub" class="block text-[12.5px] font-medium mb-1">{{ __('admin.subscription_filter') }}</label>
            <select id="f-sub" name="sub" class="input">
                <option value="">{{ __('admin.all') }}</option>
                @foreach (['active', 'expiring', 'grace', 'none'] as $v)<option value="{{ $v }}" @selected($sub === $v)>{{ __('admin.sub_filter.'.$v) }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="f-bundle" class="block text-[12.5px] font-medium mb-1">{{ __('admin.bundle_filter') }}</label>
            <select id="f-bundle" name="bundle" class="input">
                <option value="">{{ __('admin.all') }}</option>
                @foreach ($bundles as $bd)<option value="{{ $bd->id }}" @selected($bundleId === $bd->id)>{{ $bd->label }}</option>@endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn">{{ __('admin.filter') }}</button>
            @if ($filtered)<a href="{{ route('admin.businesses.index') }}" class="btn btn-quiet">{{ __('admin.clear') }}</a>@endif
        </div>
    </form>

    @if ($businesses->isEmpty())
        <x-admin.empty :title="$filtered ? __('admin.no_results') : __('admin.no_businesses')" :text="$filtered ? __('admin.no_results_text') : __('admin.no_businesses_text')" />
    @else
        <p class="text-[13px] text-mute mb-3" role="status">{{ trans_choice('admin.n_results', $businesses->total(), ['n' => $businesses->total()]) }}</p>
        <div class="panel p-0 sm:p-0 overflow-x-auto">
            <table class="table min-w-[52rem]">
                <thead><tr>
                    <th class="ps-5">{{ __('admin.business') }}</th><th>{{ __('admin.owner') }}</th><th>{{ __('admin.status_label') }}</th>
                    <th>{{ __('admin.base_plan') }}</th><th>{{ __('admin.bundles_enabled') }}</th><th class="pe-5"><span class="sr-only">{{ __('admin.actions') }}</span></th>
                </tr></thead>
                <tbody>
                @foreach ($businesses as $b)
                    @php $plan = $basePlans[$b->id] ?? null; $owner = ($owners[$b->id] ?? collect())->first(); @endphp
                    <tr>
                        <td class="ps-5">
                            <a href="{{ route('admin.businesses.show', $b) }}" class="font-medium">{{ $b->label }}</a>
                            <span class="block mt-1"><span class="chip">/{{ $b->slug }}</span></span>
                        </td>
                        <td class="text-[13px]">@if ($owner){{ $owner->email }}@else<span class="text-mute">{{ __('admin.no_owner') }}</span>@endif</td>
                        <td><x-admin.status :value="$b->status->value" /></td>
                        <td class="text-[13px]">
                            @if ($plan)
                                <x-admin.status :value="$plan->status" />
                                <span class="block text-mute mt-1">{{ $plan->expires_at ? __('admin.ends_on', ['date' => fmt_date($plan->expires_at)]) : __('admin.no_end') }}</span>
                            @else
                                <span class="text-mute">{{ __('admin.sub_filter.none') }}</span>
                            @endif
                        </td>
                        <td class="text-[13px]">{{ ($enabled[$b->id] ?? collect())->join(', ') ?: '—' }}</td>
                        <td class="pe-5 text-end whitespace-nowrap">
                            <a href="{{ route('page.show', $b->slug) }}" target="_blank" rel="noopener" class="text-[13px] me-3">{{ __('admin.open_public_page') }}</a>
                            <a href="{{ route('admin.businesses.show', $b) }}" class="btn btn-quiet btn-sm">{{ __('admin.details') }}</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $businesses->links() }}</div>
    @endif
</x-layouts.admin>
