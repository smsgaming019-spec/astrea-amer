<x-layouts.admin :title="__('admin.overview')" :purpose="__('admin.overview_purpose')">
    <section aria-label="{{ __('admin.key_figures') }}" class="grid grid-cols-2 md:grid-cols-4 border-t border-ink">
        @foreach ([
            [$businessesActive, __('admin.fig_active_businesses'), route('admin.businesses.index', ['status' => 'active'])],
            [$pendingRequests, __('admin.fig_pending_requests'), route('admin.requests.index')],
            [$expiringSoon, __('admin.fig_expiring_7d'), route('admin.subscriptions.index', ['filter' => 'expiring'])],
            [$inGrace, __('admin.fig_in_grace'), route('admin.subscriptions.index', ['status' => 'grace'])],
        ] as [$n, $label, $href])
            <a href="{{ $href }}" class="no-underline py-6 pe-6 border-b border-rule md:border-b-0 group">
                <span @class(['figure block', 'text-signal' => $n > 0 && $loop->index > 0])>{{ $n }}</span>
                <span class="block mt-2 text-[12px] text-mute group-hover:text-ink transition-colors">{{ $label }}</span>
            </a>
        @endforeach
    </section>

    <div class="grid lg:grid-cols-2 gap-x-12 gap-y-10 mt-12">
        <section>
            <h2 class="section-label mb-3">{{ __('admin.unpaid_invoices') }}</h2>
            @forelse ($unpaid as $row)
                <p class="text-[15px] tabular-nums">{{ fmt_money($row->total, $row->currency) }} <span class="text-mute text-[12px]">· {{ trans_choice('admin.n_invoices', $row->n, ['n' => $row->n]) }}</span></p>
            @empty
                <x-admin.empty :title="__('admin.no_unpaid')" />
            @endforelse
            @if ($overdue)
                <p class="mt-2 text-[13px]"><a href="{{ route('admin.invoices.index', ['filter' => 'overdue']) }}" class="text-signal">{{ trans_choice('admin.n_overdue', $overdue, ['n' => $overdue]) }}</a></p>
            @endif
            <p class="mt-4 text-[12px] text-mute">{{ __('admin.suspended_businesses_count', ['n' => $businessesSuspended]) }}</p>
        </section>

        <section>
            <h2 class="section-label mb-3">{{ __('admin.pending_requests') }}</h2>
            @if ($requests->isEmpty())
                <x-admin.empty :title="__('admin.no_pending_requests')" :text="__('admin.no_pending_requests_text')" />
            @else
                <table class="table">
                    <tbody>
                    @foreach ($requests as $r)
                        <tr>
                            <td><a href="{{ route('admin.requests.show', $r) }}">{{ $businessNames[$r->business_id] ?? '—' }}</a></td>
                            <td>{{ $bundleNames[$r->bundle_id] ?? '—' }}</td>
                            <td class="text-mute">{{ fmt_date($r->created_at, true) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section>
            <h2 class="section-label mb-3">{{ __('admin.expiring_soon') }}</h2>
            @if ($expiring->isEmpty())
                <x-admin.empty :title="__('admin.nothing_expiring')" />
            @else
                <table class="table">
                    <tbody>
                    @foreach ($expiring as $s)
                        <tr>
                            <td><a href="{{ route('admin.subscriptions.show', $s) }}">{{ $businessNames[$s->business_id] ?? '—' }}</a></td>
                            <td>{{ $s->bundle_id ? ($bundleNames[$s->bundle_id] ?? '—') : __('admin.base_plan') }}</td>
                            <td><x-admin.status :value="$s->status" /></td>
                            <td class="num">{{ fmt_date($s->status === 'grace' ? $s->grace_ends_at : $s->expires_at) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section>
            <h2 class="section-label mb-3">{{ __('admin.recent_activity') }}</h2>
            @if ($activity->isEmpty())
                <x-admin.empty :title="__('admin.no_activity')" />
            @else
                <ul class="text-[13px] divide-y divide-rule border-y border-rule">
                    @foreach ($activity as $log)
                        <li class="py-2 flex justify-between gap-4"><span><code>{{ $log->action }}</code> @if($log->business_id)<span class="text-mute">· {{ $businessNames[$log->business_id] ?? '' }}</span>@endif</span><span class="text-mute tabular-nums">{{ fmt_date($log->created_at, true) }}</span></li>
                    @endforeach
                </ul>
                <p class="mt-3 text-[13px]"><a href="{{ route('admin.activity.index') }}">{{ __('admin.see_all_activity') }}</a></p>
            @endif
        </section>
    </div>
</x-layouts.admin>
