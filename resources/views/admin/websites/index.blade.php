{{-- Super Admin · Websites: every business website with its draft/live state, search, and "+ Add New Website". --}}
<x-layouts.admin :title="__('website.index.title')" :purpose="__('website.index.purpose')">
    <x-slot:actions><a href="{{ route('admin.websites.create') }}" class="btn">{{ __('website.index.add') }}</a></x-slot:actions>

    <form method="GET" class="panel-mist grid gap-3 sm:grid-cols-[2fr_1fr_auto] items-end mb-6" role="search">
        <div>
            <label for="w-q" class="block text-[12.5px] font-medium mb-1">{{ __('admin.search') }}</label>
            <input id="w-q" name="q" type="search" value="{{ $q }}" placeholder="{{ __('website.index.search') }}" class="input">
        </div>
        <div>
            <label for="w-status" class="block text-[12.5px] font-medium mb-1">{{ __('website.index.status') }}</label>
            <select id="w-status" name="status" class="input">
                <option value="">{{ __('website.index.all') }}</option>
                <option value="live" @selected($status === 'live')>{{ __('website.index.live') }}</option>
                <option value="draft" @selected($status === 'draft')>{{ __('website.index.draft') }}</option>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn">{{ __('admin.filter') }}</button>
            @if ($q !== '' || $status)<a href="{{ route('admin.websites.index') }}" class="btn btn-quiet">{{ __('admin.clear') }}</a>@endif
        </div>
    </form>

    @if ($rows->isEmpty())
        <x-admin.empty :title="__('website.index.none')" :text="__('admin.no_results_text')" />
    @else
        <div class="panel p-0 sm:p-0 overflow-x-auto">
            <table class="table min-w-[56rem]">
                <thead><tr>
                    <th class="ps-5">{{ __('website.index.business') }}</th><th>{{ __('website.index.owner') }}</th><th>{{ __('website.index.plan') }}</th>
                    <th>{{ __('website.index.status') }}</th><th>{{ __('website.index.design') }}</th><th>{{ __('website.index.updated') }}</th>
                    <th class="pe-5"><span class="sr-only">{{ __('website.index.actions') }}</span></th>
                </tr></thead>
                <tbody>
                @foreach ($rows as $row)
                    @php $b = $row['business']; @endphp
                    <tr>
                        <td class="ps-5">
                            <a href="{{ route('admin.websites.edit', $b) }}" class="font-medium">{{ $b->label }}</a>
                            <span class="block mt-1"><span class="chip" dir="ltr">/{{ $b->slug }}</span></span>
                        </td>
                        <td class="text-[13px]" dir="ltr">{{ $row['owner']?->email ?? '—' }}</td>
                        <td class="text-[13px]">{{ $row['plan']?->label ?? __('website.index.no_plan') }}</td>
                        <td><span @class(['chip-plan', 'is-on' => $row['live']])>{{ $row['live'] ? __('website.index.live') : __('website.index.draft') }}</span></td>
                        <td class="text-[13px]">{{ __('website.index.design_'.$row['design']) }}</td>
                        <td class="text-[13px] tabular-nums">{{ $row['updated'] ? fmt_date($row['updated']) : '—' }}</td>
                        <td class="pe-5 text-end whitespace-nowrap text-[13px]">
                            <a href="{{ route('admin.websites.edit', $b) }}">{{ __('website.index.edit') }}</a>
                            · <a href="{{ route('admin.websites.preview', $b) }}" target="_blank" rel="noopener">{{ __('website.index.preview') }}</a>
                            @if ($row['live']) · <a href="{{ route('page.show', $b->slug) }}" target="_blank" rel="noopener">{{ __('website.index.open') }}</a>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.admin>
