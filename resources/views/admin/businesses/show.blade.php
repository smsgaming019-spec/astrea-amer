@php
    $owners = $users->filter(fn ($u) => $u->role->value === 'owner');
    $staff = $users->filter(fn ($u) => $u->role->value === 'staff');
    $draft = $page?->draft; $published = $page?->published;
    $draftChanged = $draft && (! $published || ($draft->updated_at && $published->published_at && $draft->updated_at->gt($published->published_at)));
    $sections = ['people' => __('admin.sec_people'), 'page' => __('admin.sec_page'), 'cards' => __('admin.sec_cards'), 'bundles' => __('admin.sec_bundles'), 'billing' => __('admin.sec_billing'), 'activity' => __('admin.sec_activity')];
@endphp
<x-layouts.admin :title="$business->label" :purpose="__('admin.business_show_purpose')">
    <x-slot:actions>
        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn">{{ __('admin.open_public_page') }}</a>
        <button type="button" class="btn btn-quiet" data-copy="{{ $publicUrl }}" data-copied="{{ __('admin.copied') }}">{{ __('admin.copy_link') }}</button>
        <a href="{{ route('admin.businesses.edit', $business) }}" class="btn btn-quiet">{{ __('admin.edit') }}</a>
    </x-slot:actions>

    {{-- Identity strip: the facts you look for first. --}}
    <div class="panel-mist flex flex-wrap items-center gap-x-8 gap-y-3 mb-6 text-[13.5px]">
        <x-admin.status :value="$business->status->value" />
        <span class="chip">{{ preg_replace('#^https?://#', '', $publicUrl) }}</span>
        <span><span class="text-mute">{{ __('admin.owner') }}:</span> {{ $owners->first()?->email ?? __('admin.no_owner') }}</span>
        <span><span class="text-mute">{{ __('admin.currency') }}:</span> {{ $business->currency }}</span>
        <span><span class="text-mute">{{ __('admin.timezone') }}:</span> {{ $business->timezone }}</span>
    </div>
    @if ($business->status->value === 'suspended')
        <div class="flash flash-error" role="status">{{ $business->suspension_cause === 'base_plan_expired' ? __('admin.suspended_base_plan') : __('admin.suspended_manual_note') }}</div>
    @endif

    {{-- Jump links between the sections of this page. --}}
    <nav class="sticky top-[3.6rem] z-20 -mx-5 lg:mx-0 px-5 lg:px-0 py-2 bg-paper/90 backdrop-blur overflow-x-auto mb-6 border-b border-rule" aria-label="{{ __('admin.sections') }}">
        <ul class="flex gap-1 text-[13px] whitespace-nowrap">
            @foreach ($sections as $id => $label)
                <li><a href="#sec-{{ $id }}" class="inline-block rounded-full px-3 py-1 no-underline text-graphite hover:bg-mist hover:text-ink">{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>

    <div class="grid xl:grid-cols-[1fr_20rem] gap-6 items-start">
        <div class="space-y-6 min-w-0">
            {{-- People --}}
            <section id="sec-people" class="panel scroll-mt-32" aria-labelledby="h-people">
                <div class="flex flex-wrap justify-between items-baseline gap-3 mb-3">
                    <h2 id="h-people" class="font-semibold text-[16px]">{{ __('admin.sec_people') }}</h2>
                    <span class="flex gap-2">
                        <a class="btn btn-quiet btn-sm" href="{{ route('admin.accounts.create', ['business' => $business->id, 'role' => 'owner']) }}">{{ __('admin.add_owner') }}</a>
                        <a class="btn btn-quiet btn-sm" href="{{ route('admin.accounts.create', ['business' => $business->id, 'role' => 'staff']) }}">{{ __('admin.add_staff') }}</a>
                    </span>
                </div>
                @if ($users->isEmpty())
                    <x-admin.empty :title="__('admin.no_accounts')" :text="__('admin.no_accounts_text')" />
                @else
                    <x-cards>
                        @foreach ($owners->concat($staff) as $u)
                            <x-item :title="$u->name" :mark="$u->name" class="item--person" :href="route('admin.accounts.edit', $u)" :sub="$u->email" :facts="[__('admin.role_label') => __('admin.role.'.$u->role->value), __('admin.last_login') => $u->last_login_at ? fmt_date($u->last_login_at, true) : __('admin.never')]">
                                <x-slot:status><x-admin.status :value="$u->status->value" /></x-slot:status>
                                @if ($u->must_set_password)<p class="item__note">{{ __('admin.password_not_set') }}</p>@endif
                            </x-item>
                        @endforeach
                    </x-cards>
                @endif
            </section>

            {{-- Public page and draft --}}
            <section id="sec-page" class="panel scroll-mt-32" aria-labelledby="h-page">
                <div class="flex flex-wrap justify-between items-baseline gap-3 mb-3">
                    <h2 id="h-page" class="font-semibold text-[16px]">{{ __('admin.sec_page') }}</h2>
                    <a href="{{ route('admin.businesses.page', $business) }}" class="btn btn-quiet btn-sm">{{ __('admin.manage_page') }}</a>
                </div>
                <dl class="grid sm:grid-cols-3 gap-4 text-[13.5px]">
                    <div><dt class="section-label mb-1">{{ __('admin.page_published') }}</dt>
                        <dd>@if ($published)<span class="status status-on">{{ __('admin.version_n', ['n' => $published->version_no]) }}</span><span class="block text-mute mt-1">{{ fmt_date($published->published_at, true) }}</span>@else<span class="status status-off">{{ __('admin.page_not_published') }}</span>@endif</dd></div>
                    <div><dt class="section-label mb-1">{{ __('admin.page_draft') }}</dt>
                        <dd>@if ($draftChanged)<span class="status status-alert">{{ __('admin.draft_unpublished') }}</span>@elseif ($draft)<span class="status status-off">{{ __('admin.draft_same') }}</span>@else<span class="text-mute">—</span>@endif</dd></div>
                    <div><dt class="section-label mb-1">{{ __('admin.page_address') }}</dt>
                        <dd class="flex flex-wrap items-center gap-2"><a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="break-all">{{ $publicUrl }}</a></dd></div>
                </dl>
                <p class="hint">{{ __('admin.url_never_changes') }}</p>
            </section>

            {{-- NFC cards and QR codes --}}
            <section id="sec-cards" class="panel scroll-mt-32" aria-labelledby="h-cards">
                <div class="flex flex-wrap justify-between items-baseline gap-3 mb-3">
                    <h2 id="h-cards" class="font-semibold text-[16px]">{{ __('admin.sec_cards') }}</h2>
                    <span class="flex gap-2">
                        <a href="{{ route('admin.nfc.index', ['business' => $business->id]) }}" class="btn btn-quiet btn-sm">{{ __('nfc.business_cards_link') }}</a>
                        <a href="{{ route('admin.businesses.analytics', $business) }}" class="btn btn-quiet btn-sm">{{ __('nfc.business_analytics_link') }}</a>
                    </span>
                </div>
                @if ($cards->isEmpty() && $qrCodes->isEmpty())
                    <x-admin.empty :title="__('admin.no_cards')" :text="__('admin.no_cards_text')" />
                @else
                    <x-cards>
                        @foreach ($cards as $c)
                            <x-item :title="$c->label ?: __('nfc.form.'.$c->form)" :sub="__('nfc.form.'.$c->form).' · '.strtoupper($c->chip_type).' · '.__('nfc.purpose.'.$c->purpose)">
                                <x-slot:status><x-admin.status :value="$c->status" /></x-slot:status>
                                <p class="item__text" dir="ltr">NFC {{ preg_replace('#^https?://#', '', $c->tapUrl()) }}<br>QR {{ preg_replace('#^https?://#', '', $c->printedQrUrl()) }}</p>
                                <x-slot:actions><button type="button" class="btn btn-quiet btn-sm" data-copy="{{ $c->tapUrl() }}" data-copied="{{ __('admin.copied') }}">{{ __('admin.copy_link') }}</button></x-slot:actions>
                            </x-item>
                        @endforeach
                        @foreach ($qrCodes as $qr)
                            <x-item :title="$qr->label ?? __('admin.qr_code')" :sub="__('admin.qr_code')">
                                <x-slot:status><x-admin.status :value="$qr->status" /></x-slot:status>
                                <p class="item__text" dir="ltr">QR {{ preg_replace('#^https?://#', '', $qr->url()) }}</p>
                                <x-slot:actions><button type="button" class="btn btn-quiet btn-sm" data-copy="{{ $qr->url() }}" data-copied="{{ __('admin.copied') }}">{{ __('admin.copy_link') }}</button></x-slot:actions>
                            </x-item>
                        @endforeach
                    </x-cards>
                @endif
            </section>

            {{-- Bundles --}}
            <section id="sec-bundles" class="panel scroll-mt-32" aria-labelledby="h-bundles">
                <h2 id="h-bundles" class="font-semibold text-[16px] mb-3">{{ __('admin.sec_bundles') }}</h2>
                <x-cards>
                    @foreach ($bundles as $bundle)
                        @php $st = $bundleStatus[$bundle->id] ?? 'locked'; $open = $subscriptions->first(fn ($s) => $s->bundle_id === $bundle->id && in_array($s->status, ['scheduled', 'active', 'grace'])); @endphp
                        <x-item :title="$bundle->label">
                            <x-slot:status><x-admin.status :value="$st" /></x-slot:status>
                            <p class="item__text">{{ $bundle->features->pluck('label')->join(' · ') }}</p>
                            @if ($open || $business->isActive())
                                <x-slot:actions>
                                    @if ($open)
                                        <a href="{{ route('admin.subscriptions.show', $open) }}" class="btn btn-quiet btn-sm">{{ __('admin.view_subscription') }}</a>
                                    @else
                                        <a href="{{ route('admin.subscriptions.create', ['business' => $business->id, 'bundle' => $bundle->id]) }}" class="btn btn-quiet btn-sm">{{ __('admin.unlock') }}</a>
                                    @endif
                                </x-slot:actions>
                            @endif
                        </x-item>
                    @endforeach
                </x-cards>
                <p class="hint">{{ __('admin.unlock_explainer') }}</p>

                <h3 class="section-label mt-6 mb-2">{{ __('admin.activation_requests') }}</h3>
                @if ($requests->isEmpty())
                    <p class="text-[13.5px] text-mute">{{ __('admin.no_requests_business') }}</p>
                @else
                    <ul class="divide-y divide-rule">
                        @foreach ($requests as $r)
                            <li class="queue-row">
                                <div class="min-w-0">
                                    <p class="font-medium">{{ $bundles->firstWhere('id', $r->bundle_id)?->label ?? __('admin.base_plan') }}</p>
                                    <p class="text-[12.5px] text-mute">{{ fmt_date($r->created_at, true) }}</p>
                                </div>
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <x-admin.status :value="$r->status" />
                                    @if ($r->status === 'pending')<x-admin.payment-state :req="$r" />@endif
                                    <a href="{{ route('admin.requests.show', $r) }}" class="btn btn-quiet btn-sm">{{ $r->status === 'pending' ? __('admin.review') : __('admin.open') }}</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Billing --}}
            <section id="sec-billing" class="panel scroll-mt-32" aria-labelledby="h-billing">
                <div class="flex flex-wrap justify-between items-baseline gap-3 mb-3">
                    <h2 id="h-billing" class="font-semibold text-[16px]">{{ __('admin.sec_billing') }}</h2>
                    <span class="flex gap-2">
                        @if ($business->isActive())<a class="btn btn-quiet btn-sm" href="{{ route('admin.subscriptions.create', ['business' => $business->id]) }}">{{ __('admin.new_subscription') }}</a>@endif
                        <a class="btn btn-quiet btn-sm" href="{{ route('admin.invoices.create', ['business' => $business->id]) }}">{{ __('admin.new_invoice') }}</a>
                    </span>
                </div>
                <h3 class="section-label mb-2">{{ __('admin.subscriptions') }}</h3>
                @include('admin.subscriptions._table', ['subs' => $subscriptions, 'businessNames' => null, 'bundleNames' => $bundles->pluck('label', 'id')])
                <h3 class="section-label mt-6 mb-2">{{ __('admin.invoices') }}</h3>
                @include('admin.invoices._table', ['invoices' => $invoices, 'businessNames' => null])
            </section>

            {{-- Activity --}}
            <section id="sec-activity" class="panel scroll-mt-32" aria-labelledby="h-activity">
                <div class="flex flex-wrap justify-between items-baseline gap-3 mb-3">
                    <h2 id="h-activity" class="font-semibold text-[16px]">{{ __('admin.sec_activity') }}</h2>
                    <a href="{{ route('admin.activity.index', ['business' => $business->id]) }}" class="text-[13px]">{{ __('admin.see_all_activity') }}</a>
                </div>
                @if ($activity->isEmpty())
                    <p class="text-[13.5px] text-mute">{{ __('admin.no_activity') }}</p>
                @else
                    <ul class="divide-y divide-rule text-[13px]">
                        @foreach ($activity as $log)
                            <li class="py-2 flex flex-wrap justify-between gap-x-4 gap-y-1">
                                <span><span class="chip">{{ $log->action }}</span> <span class="text-mute">· {{ $log->actor_user_id ? ($actors[$log->actor_user_id] ?? '—') : __('admin.system_actor') }}</span></span>
                                <span class="text-mute tabular-nums">{{ fmt_date($log->created_at, true) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <aside class="space-y-6 xl:sticky xl:top-32">
            <section class="panel" aria-labelledby="h-preview">
                <h2 id="h-preview" class="font-semibold text-[15px] mb-1">{{ __('admin.dashboard_preview') }}</h2>
                <p class="text-[13px] text-mute mb-3">{{ __('admin.dashboard_preview_explainer') }}</p>
                <x-admin.action :action="route('admin.businesses.dashboard-preview', $business)" :label="__('admin.dashboard_preview_open')" reason />
            </section>
            <section class="panel" aria-labelledby="h-status">
                <h2 id="h-status" class="font-semibold text-[15px] mb-3">{{ __('admin.status_actions') }}</h2>
                @if ($business->status->value === 'active')
                    <p class="text-[13px] text-mute mb-3">{{ __('admin.suspend_explainer') }}</p>
                    <x-admin.action :action="route('admin.businesses.suspend', $business)" :label="__('admin.suspend_business')" :confirm="__('admin.confirm_suspend_business', ['name' => $business->label])" reason danger />
                @else
                    @if ($business->suspension_cause === 'base_plan_expired')
                        <p class="text-[13px] text-gold-deep mb-3">{{ __('admin.suspended_base_plan') }}</p>
                    @endif
                    <x-admin.action :action="route('admin.businesses.reactivate', $business)" :label="__('admin.reactivate_business')" :confirm="__('admin.confirm_reactivate_business', ['name' => $business->label])" />
                @endif
                @if ($business->status->value !== 'archived')
                    <p class="text-[13px] text-mute mt-6 mb-3">{{ __('admin.archive_explainer') }}</p>
                    <x-admin.action :action="route('admin.businesses.archive', $business)" :label="__('admin.archive_business')" :confirm="__('admin.confirm_archive_business', ['name' => $business->label])" reason danger />
                @endif
            </section>
        </aside>
    </div>
</x-layouts.admin>
