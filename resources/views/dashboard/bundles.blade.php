<x-layouts.owner :title="__('owner.nav_bundles')" :purpose="__('owner.bundles_purpose')">
    <div class="space-y-10">
        @forelse ($bundles as $bundle)
            @php
                $status = $statuses[$bundle->id] ?? 'locked';
                $open = in_array($status, ['active', 'grace', 'partial'], true);
                $sentAt = $pending[$bundle->id] ?? null;
                $rejected = $lastRejected[$bundle->id] ?? null;
            @endphp
            <section class="border-t border-ink pt-5 grid md:grid-cols-[1fr_16rem] gap-6" aria-labelledby="bundle-{{ $bundle->id }}">
                <div>
                    <div class="flex items-center gap-3">
                        <h2 id="bundle-{{ $bundle->id }}" class="text-[20px] font-semibold tracking-tight">{{ $bundle->label }}</h2>
                        @if ($open)
                            <x-admin.status :value="$status" />
                        @else
                            <span class="status status-off">🔒 {{ __('admin.status.locked') }}</span>
                        @endif
                    </div>
                    <p class="text-[14px] text-mute mt-2 max-w-prose">{{ (app()->getLocale() === 'ar' ? $bundle->description_ar : $bundle->description_en) ?: __('owner.bundle_no_description') }}</p>
                    <ul class="mt-4 space-y-1.5 text-[14px]">
                        @foreach ($bundle->features as $f)
                            <li class="flex gap-2"><span aria-hidden="true" class="text-signal">—</span>{{ $f->label }}</li>
                        @endforeach
                    </ul>
                    @unless ($open)
                        @if (in_array($bundle->key, ['loyalty', 'marketing', 'engagement'], true))
                            <p class="mt-4"><a href="{{ route('site.demo', ['bundle' => $bundle->key]) }}{{ app()->getLocale() === 'ar' ? '?lang=ar' : '' }}" target="_blank" rel="noopener" class="btn btn-quiet">{{ __('owner.demo_link') }}</a></p>
                            <p class="hint mt-2">{{ __('owner.demo_note') }}</p>
                        @endif
                    @endunless
                </div>
                <div class="text-[14px]">
                    @php $bundlePrices = $prices[$bundle->id] ?? collect(); @endphp
                    <p class="section-label mb-2">{{ __('admin.price') }}</p>
                    @forelse ($bundlePrices as $p)
                        <p class="tabular-nums">{{ fmt_money($p->amount, $p->currency) }} <span class="text-mute">/ {{ __('admin.period.'.$p->period) }}</span></p>
                    @empty
                        <p class="text-mute">{{ __('owner.price_on_request') }}</p>
                    @endforelse

                    <div class="mt-5">
                        @if ($open)
                            <p class="text-mute text-[13px]">{{ __('owner.bundle_active_note') }}</p>
                        @elseif ($sentAt)
                            <p class="text-[13px]">{{ __('owner.request_pending', ['date' => fmt_date($sentAt, tz: $business->timezone)]) }}</p>
                        @elseif (auth()->user()->isOwner())
                            @if ($rejected)
                                <p class="text-[13px] text-mute mb-3">{{ __('owner.request_rejected_before', ['date' => fmt_date($rejected->decided_at, tz: $business->timezone)]) }}@if($rejected->decision_note) — {{ $rejected->decision_note }}@endif</p>
                            @endif
                            <form method="POST" action="{{ route('dashboard.bundles.request', $bundle) }}" data-confirm="{{ __('owner.confirm_request', ['bundle' => $bundle->label]) }}" novalidate>
                                @csrf
                                <label for="msg-{{ $bundle->id }}" class="sr-only">{{ __('owner.request_message') }}</label>
                                <textarea id="msg-{{ $bundle->id }}" name="message" rows="2" maxlength="1000" class="input text-[13px]" placeholder="{{ __('owner.request_message') }}"></textarea>
                                <button type="submit" class="btn mt-3 w-full justify-center">{{ __('owner.request_activation') }}</button>
                            </form>
                            <p class="hint mt-2">{{ __('owner.request_how') }}</p>
                        @else
                            <p class="text-[13px] text-mute">{{ __('owner.ask_owner') }}</p>
                        @endif
                    </div>
                </div>
            </section>
        @empty
            <x-admin.empty :title="__('owner.no_bundles')" :text="''" />
        @endforelse
    </div>
</x-layouts.owner>
