<x-layouts.owner :title="__('loyalty.owner.nav.customers')" :purpose="__('loyalty.owner.customers_purpose')">
    @include('dashboard.loyalty._nav')
    <form method="GET" class="flex flex-wrap gap-3 items-end mb-6" role="search">
        <div class="field mb-0"><label for="q">{{ __('loyalty.owner.search') }}</label><input id="q" name="q" type="search" value="{{ $q }}" class="input w-64"></div>
        <div class="field mb-0"><label for="filter">{{ __('loyalty.owner.filter') }}</label>
            <select id="filter" name="filter" class="input">
                <option value="">{{ __('loyalty.owner.filter_all') }}</option>
                @foreach (['reward', 'locked', 'blocked'] as $f)<option value="{{ $f }}" @selected($filter === $f)>{{ __('loyalty.owner.filter_'.$f) }}</option>@endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-quiet">{{ __('loyalty.owner.show') }}</button>
    </form>

    @if ($total > 0 && auth()->user()->isOwner())
        <div class="flex flex-wrap items-center gap-4 mb-6">
            <a href="{{ route('dashboard.loyalty.customers.file') }}" class="btn" download>{{ __('loyalty.owner.download') }}</a>
            <p class="text-[13px] text-mute">{{ __('loyalty.owner.download_hint', ['n' => $total]) }}</p>
        </div>
    @endif

    @if ($customers->isEmpty())
        <x-admin.empty :title="__('loyalty.owner.no_customers')" :text="__('loyalty.owner.no_customers_text')" />
    @else
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('loyalty.owner.name') }}</th><th>{{ __('loyalty.owner.phone') }}</th><th>{{ __('loyalty.owner.registered') }}</th><th>{{ __('loyalty.owner.counter') }}</th><th>{{ __('loyalty.owner.last_visit') }}</th></tr></thead>
            <tbody>
            @foreach ($customers as $c)
                @php [$cycle, $n] = $c->progress(); @endphp
                <tr>
                    <td><a href="{{ route('dashboard.loyalty.customer', $c) }}" class="font-medium">{{ $c->name }}</a>
                        @if ($c->status === 'blocked')<span class="status status-danger ms-2">{{ __('loyalty.owner.blocked') }}</span>@elseif ($c->isLocked())<span class="status status-alert ms-2">{{ __('loyalty.owner.locked') }}</span>@endif</td>
                    <td dir="ltr" class="num">{{ $c->phone }}</td>
                    <td>{{ fmt_date($c->registered_at, tz: $business->timezone) }}</td>
                    <td class="num">{{ __('loyalty.owner.n_of_7', ['n' => $n, 'max' => \App\Models\LoyaltyCustomer::VISITS_PER_REWARD]) }}</td>
                    <td>{{ $c->visits_max_visited_at ? fmt_date(\Carbon\Carbon::parse($c->visits_max_visited_at), true, $business->timezone) : '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <div class="mt-6">{{ $customers->links() }}</div>
    @endif
</x-layouts.owner>
