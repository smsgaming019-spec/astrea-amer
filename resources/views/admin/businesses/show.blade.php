<x-layouts.admin :title="$business->label" :purpose="__('admin.business_show_purpose')">
    <x-slot:actions>
        <a href="{{ route('admin.businesses.edit', $business) }}" class="btn btn-quiet">{{ __('admin.edit') }}</a>
    </x-slot:actions>

    <div class="grid lg:grid-cols-[1fr_20rem] gap-12">
        <div class="space-y-12 min-w-0">
            <section>
                <h2 class="section-label mb-3">{{ __('admin.details') }}</h2>
                <x-admin.dl :items="[
                    __('admin.status_label') => __('admin.status.'.$business->status->value),
                    __('admin.name_ar') => $business->name_ar ?: '—',
                    __('admin.page_path') => config('astrea.public_domain').'/'.$business->slug,
                    __('admin.category') => $business->category ?: '—',
                    __('admin.timezone') => $business->timezone,
                    __('admin.default_language') => $business->default_locale === 'ar' ? 'العربية' : 'English',
                    __('admin.currency') => $business->currency,
                    __('admin.phone') => $business->contact_phone ?: '—',
                    __('admin.email') => $business->contact_email ?: '—',
                    __('admin.address') => $business->address ?: '—',
                    __('admin.created') => fmt_date($business->created_at, true),
                ]" />
            </section>

            <section>
                <h2 class="section-label mb-3">{{ __('admin.bundles') }}</h2>
                <table class="table">
                    <thead><tr><th>{{ __('admin.bundle') }}</th><th>{{ __('admin.status_label') }}</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($bundles as $bundle)
                        @php $st = $bundleStatus[$bundle->id] ?? 'locked'; $open = $subscriptions->first(fn ($s) => $s->bundle_id === $bundle->id && in_array($s->status, ['scheduled', 'active', 'grace'])); @endphp
                        <tr>
                            <td>{{ $bundle->label }}<span class="block text-mute text-[12px]">{{ $bundle->features->pluck('label')->join(' · ') }}</span></td>
                            <td><x-admin.status :value="$st" /></td>
                            <td class="text-end">
                                @if ($open)
                                    <a href="{{ route('admin.subscriptions.show', $open) }}">{{ __('admin.view_subscription') }}</a>
                                @elseif ($business->isActive())
                                    <a href="{{ route('admin.subscriptions.create', ['business' => $business->id, 'bundle' => $bundle->id]) }}">{{ __('admin.unlock') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <p class="hint mt-2">{{ __('admin.unlock_explainer') }}</p>
            </section>

            <section>
                <div class="flex justify-between items-baseline mb-3">
                    <h2 class="section-label">{{ __('admin.accounts') }}</h2>
                    <span class="text-[13px] space-x-4 rtl:space-x-reverse">
                        <a href="{{ route('admin.accounts.create', ['business' => $business->id, 'role' => 'owner']) }}">{{ __('admin.add_owner') }}</a>
                        <a href="{{ route('admin.accounts.create', ['business' => $business->id, 'role' => 'staff']) }}">{{ __('admin.add_staff') }}</a>
                    </span>
                </div>
                @if ($users->isEmpty())
                    <x-admin.empty :title="__('admin.no_accounts')" :text="__('admin.no_accounts_text')" />
                @else
                    <table class="table">
                        <tbody>
                        @foreach ($users as $u)
                            <tr>
                                <td><a href="{{ route('admin.accounts.edit', $u) }}">{{ $u->name }}</a><span class="block text-mute">{{ $u->email }}</span></td>
                                <td>{{ __('admin.role.'.$u->role->value) }}</td>
                                <td><x-admin.status :value="$u->status->value" />@if($u->must_set_password)<span class="block text-[11px] text-mute mt-1">{{ __('admin.password_not_set') }}</span>@endif</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            <section>
                <div class="flex justify-between items-baseline mb-3">
                    <h2 class="section-label">{{ __('admin.subscriptions') }}</h2>
                    @if ($business->isActive())<a class="text-[13px]" href="{{ route('admin.subscriptions.create', ['business' => $business->id]) }}">{{ __('admin.new_subscription') }}</a>@endif
                </div>
                @include('admin.subscriptions._table', ['subs' => $subscriptions, 'businessNames' => null, 'bundleNames' => $bundles->pluck('label', 'id')])
            </section>

            <section>
                <div class="flex justify-between items-baseline mb-3">
                    <h2 class="section-label">{{ __('admin.invoices') }}</h2>
                    <a class="text-[13px]" href="{{ route('admin.invoices.create', ['business' => $business->id]) }}">{{ __('admin.new_invoice') }}</a>
                </div>
                @include('admin.invoices._table', ['invoices' => $invoices, 'businessNames' => null])
            </section>

            <section>
                <h2 class="section-label mb-3">{{ __('admin.activation_requests') }}</h2>
                @if ($requests->isEmpty())
                    <x-admin.empty :title="__('admin.no_requests_business')" />
                @else
                    <table class="table"><tbody>
                    @foreach ($requests as $r)
                        <tr><td><a href="{{ route('admin.requests.show', $r) }}">{{ $bundles->firstWhere('id', $r->bundle_id)?->name_en }}</a></td><td><x-admin.status :value="$r->status" /></td><td class="text-mute">{{ fmt_date($r->created_at, true) }}</td></tr>
                    @endforeach
                    </tbody></table>
                @endif
            </section>
        </div>

        <aside class="space-y-8">
            <section class="border-t border-ink pt-4">
                <h2 class="section-label mb-3">{{ __('admin.status_actions') }}</h2>
                @if ($business->status->value === 'active')
                    <p class="text-[13px] text-mute mb-3">{{ __('admin.suspend_explainer') }}</p>
                    <x-admin.action :action="route('admin.businesses.suspend', $business)" :label="__('admin.suspend_business')" :confirm="__('admin.confirm_suspend_business', ['name' => $business->label])" reason danger />
                @else
                    @if ($business->suspension_cause === 'base_plan_expired')
                        <p class="text-[13px] text-signal mb-3">{{ __('admin.suspended_base_plan') }}</p>
                    @endif
                    <x-admin.action :action="route('admin.businesses.reactivate', $business)" :label="__('admin.reactivate_business')" :confirm="__('admin.confirm_reactivate_business', ['name' => $business->label])" />
                @endif
                @if ($business->status->value !== 'archived')
                    <p class="text-[13px] text-mute mt-6 mb-3">{{ __('admin.archive_explainer') }}</p>
                    <x-admin.action :action="route('admin.businesses.archive', $business)" :label="__('admin.archive_business')" :confirm="__('admin.confirm_archive_business', ['name' => $business->label])" reason danger />
                @endif
            </section>
            <section class="border-t border-rule pt-4">
                <h2 class="section-label mb-3">{{ __('admin.dashboard_preview') }}</h2>
                <p class="text-[13px] text-mute mb-3">{{ __('admin.dashboard_preview_explainer') }}</p>
                <x-admin.action :action="route('admin.businesses.dashboard-preview', $business)" :label="__('admin.dashboard_preview_open')" reason />
            </section>
            <section class="border-t border-rule pt-4 text-[13px]">
                <a href="{{ route('admin.businesses.page', $business) }}" class="block mb-2">{{ __('admin.manage_page') }}</a>
                <a href="{{ route('admin.nfc.index', ['business' => $business->id]) }}" class="block mb-2">{{ __('nfc.business_cards_link') }}</a>
                <a href="{{ route('admin.businesses.analytics', $business) }}" class="block mb-2">{{ __('nfc.business_analytics_link') }}</a>
                <a href="{{ route('admin.activity.index', ['business' => $business->id]) }}">{{ __('admin.business_activity') }}</a>
            </section>
        </aside>
    </div>
</x-layouts.admin>
