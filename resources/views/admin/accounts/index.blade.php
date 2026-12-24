<x-layouts.admin :title="__('admin.accounts')" :purpose="__('admin.accounts_purpose')">
    <x-slot:actions><a href="{{ route('admin.accounts.create') }}" class="btn">{{ __('admin.new_account') }}</a></x-slot:actions>

    <form method="GET" class="panel-mist grid gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_auto] items-end mb-6" role="search">
        <div>
            <label for="f-q" class="block text-[12.5px] font-medium mb-1">{{ __('admin.search') }}</label>
            <input id="f-q" name="q" type="search" value="{{ $q }}" placeholder="{{ __('admin.account_search_placeholder') }}" class="input">
        </div>
        <div>
            <label for="f-role" class="block text-[12.5px] font-medium mb-1">{{ __('admin.role_label') }}</label>
            <select id="f-role" name="role" class="input">
                <option value="">{{ __('admin.all') }}</option>
                @foreach (['super_admin', 'owner', 'staff'] as $v)<option value="{{ $v }}" @selected($role === $v)>{{ __('admin.role.'.$v) }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="f-status" class="block text-[12.5px] font-medium mb-1">{{ __('admin.status_label') }}</label>
            <select id="f-status" name="status" class="input">
                <option value="">{{ __('admin.all') }}</option>
                @foreach (['active', 'suspended'] as $v)<option value="{{ $v }}" @selected($status === $v)>{{ __('admin.status.'.$v) }}</option>@endforeach
            </select>
        </div>
        <button type="submit" class="btn">{{ __('admin.filter') }}</button>
    </form>

    @if ($users->isEmpty())
        <x-admin.empty :title="__('admin.no_results')" />
    @else
        <p class="text-[13px] text-mute mb-3" role="status">{{ trans_choice('admin.n_accounts', $users->total(), ['n' => $users->total()]) }}</p>
        {{-- One square card per person, same shape as the Businesses page (owner 2026-12-23). A round letter = a person. --}}
        <ul class="biz-cards" role="list" data-cards>
            @foreach ($users as $u)
                <li class="biz-card biz-card--person">
                    <span class="biz-card__status"><x-admin.status :value="$u->status->value" /></span>
                    <span class="biz-card__logo biz-card__logo--empty" aria-hidden="true">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                    <h2 class="biz-card__name" title="{{ $u->name }}" dir="auto">{{ $u->name }}</h2>
                    <p class="biz-card__line" title="{{ $u->email }}" dir="ltr">{{ $u->email }}</p>
                    <p class="biz-card__line biz-card__role">{{ __('admin.role.'.$u->role->value) }}@if ($u->business) · <bdi>{{ $u->business->label }}</bdi>@endif</p>
                    <p class="biz-card__line biz-card__seen">
                        @if ($u->must_set_password){{ __('admin.password_not_set') }}@elseif ($u->last_login_at){{ __('admin.last_login') }}: <bdi dir="ltr">{{ fmt_date($u->last_login_at, true) }}</bdi>@else{{ __('admin.never_signed_in') }}@endif
                    </p>
                    @unless ($u->isSuperAdmin())
                        <div class="biz-card__actions">
                            @if ($u->business)<a href="{{ route('admin.businesses.show', $u->business) }}" class="btn btn-quiet btn-sm">{{ __('admin.open_business') }}<span class="sr-only"> — {{ $u->name }}</span></a>@endif
                            <a href="{{ route('admin.accounts.edit', $u) }}" class="btn btn-sm">{{ __('admin.details') }}<span class="sr-only"> — {{ $u->name }}</span></a>
                        </div>
                    @endunless
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $users->links() }}</div>
    @endif
</x-layouts.admin>
