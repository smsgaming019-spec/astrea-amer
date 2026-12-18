@php
    use App\Http\Controllers\Dashboard\BundleController;
    $ar = app()->getLocale() === 'ar';
    $isOwner = auth()->user()->isOwner();
@endphp
<x-layouts.owner :title="__('owner.nav_bundles')" :purpose="__('owner.bundles_purpose')">
    {{-- How unlocking works, in four honest steps. Money moves outside ASTREA; ASTREA enables the bundle. --}}
    <ol class="grid grid-cols-2 md:grid-cols-4 gap-px bg-rule rounded-[var(--radius-m)] overflow-hidden border border-rule mb-10" aria-label="{{ __('owner.unlock_steps_label') }}">
        @foreach (__('owner.unlock_steps') as $i => $step)
            <li class="bg-paper p-4">
                <span class="section-label">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                <p class="mt-1.5 text-[13.5px] leading-snug">{{ $step }}</p>
            </li>
        @endforeach
    </ol>

    <div class="space-y-5">
        @forelse ($bundles as $bundle)
            @php
                $status = $statuses[$bundle->id] ?? 'locked';
                $open = in_array($status, ['active', 'grace', 'partial'], true);
                $req = $pending[$bundle->id] ?? null;
                $rejected = $lastRejected[$bundle->id] ?? null;
                $hasDemo = in_array($bundle->key, BundleController::DEMOS, true);
                $bundlePrices = $prices[$bundle->id] ?? collect();
                $state = $open ? $status : ($req ? 'pending' : 'locked');
            @endphp
            <section @class(['bundle panel grid lg:grid-cols-[1fr_19rem] gap-6 lg:gap-10', 'bundle--open' => $open]) aria-labelledby="bundle-{{ $bundle->id }}">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 id="bundle-{{ $bundle->id }}" class="text-[21px] font-semibold tracking-[-0.015em]">{{ $bundle->label }}</h2>
                        <span @class(['status', 'status-on' => $state === 'active', 'status-alert' => in_array($state, ['grace', 'partial', 'pending'], true), 'status-off' => $state === 'locked'])>{{ __('owner.bundle_state.'.$state) }}</span>
                    </div>
                    <p class="text-[14.5px] text-mute mt-2 max-w-[60ch]">{{ ($ar ? $bundle->description_ar : $bundle->description_en) ?: __('owner.bundle_no_description') }}</p>

                    <p class="section-label mt-5 mb-2">{{ __('owner.whats_inside') }}</p>
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($bundle->features as $f)
                            <li class="rounded-full border border-rule px-3 py-1 text-[13px]">{{ $f->label }}</li>
                        @endforeach
                    </ul>
                </div>

                {{-- Next step: exactly the actions this user is allowed to take. --}}
                <div class="panel-mist flex flex-col gap-4 self-start">
                    <div>
                        <p class="section-label mb-1">{{ __('admin.price') }}</p>
                        @forelse ($bundlePrices as $p)
                            <p class="text-[15px] font-medium tabular-nums">{{ fmt_money($p->amount, $p->currency) }} <span class="text-mute font-normal text-[13px]">/ {{ __('admin.period.'.$p->period) }}</span></p>
                        @empty
                            <p class="text-[14px] text-mute">{{ __('owner.price_on_request') }}</p>
                        @endforelse
                    </div>

                    @if ($open)
                        <p class="text-[13.5px]">{{ __('owner.bundle_note.'.$status) }}</p>
                        @if ($manage[$bundle->id])
                            <a href="{{ $manage[$bundle->id] }}" class="btn w-full">{{ __('owner.manage') }}</a>
                        @else
                            <p class="hint mt-0">{{ __('owner.manage_no_access') }}</p>
                        @endif
                    @else
                        @if ($hasDemo)
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" class="btn btn-quiet" data-demo-open="{{ $bundle->key }}" data-demo-name="{{ $bundle->label }}" data-demo-tour="1" aria-haspopup="dialog">{{ __('owner.watch_demo') }}</button>
                                <button type="button" class="btn btn-quiet" data-demo-open="{{ $bundle->key }}" data-demo-name="{{ $bundle->label }}" aria-haspopup="dialog">{{ __('owner.try_demo') }}</button>
                            </div>
                        @endif

                        @if ($req)
                            <div class="text-[13.5px] space-y-1">
                                <p class="font-medium">{{ __('owner.request_pending', ['date' => fmt_date($req->created_at, tz: $business->timezone)]) }}</p>
                                @if ($req->paymentReported())
                                    <p class="text-mute">{{ __('owner.payment_reported_line', ['amount' => $req->payment_amount !== null ? fmt_money($req->payment_amount, $req->payment_currency) : '—', 'ref' => $req->payment_reference ?: '—']) }}</p>
                                @endif
                                <p class="text-mute">{{ $req->paymentVerified() ? __('owner.payment_verified_line') : __('owner.payment_waiting_line') }}</p>
                            </div>
                        @elseif ($isOwner)
                            @if ($rejected)
                                <p class="text-[13px] text-mute">{{ __('owner.request_rejected_before', ['date' => fmt_date($rejected->decided_at, tz: $business->timezone)]) }}@if($rejected->decision_note) — {{ $rejected->decision_note }}@endif</p>
                            @endif
                            <details class="group" @if ($errors->any() && old('bundle_key') === $bundle->key) open @endif>
                                <summary class="btn w-full list-none [&::-webkit-details-marker]:hidden">{{ __('owner.request_activation') }}</summary>
                                <form method="POST" action="{{ route('dashboard.bundles.request', $bundle) }}" class="mt-4" data-confirm="{{ __('owner.confirm_request', ['bundle' => $bundle->label]) }}" novalidate>
                                    @csrf
                                    <input type="hidden" name="bundle_key" value="{{ $bundle->key }}">
                                    <p class="hint mt-0 mb-1">{{ __('owner.payment_optional_hint') }}</p>
                                    <div class="grid grid-cols-[1fr_1.3fr] gap-2">
                                        <div>
                                            <label for="amt-{{ $bundle->id }}" class="block text-[12.5px] font-medium mb-1">{{ __('owner.payment_amount', ['currency' => $business->currency]) }}</label>
                                            <input id="amt-{{ $bundle->id }}" name="payment_amount" type="number" inputmode="decimal" min="0" step="0.01" class="input" value="{{ old('bundle_key') === $bundle->key ? old('payment_amount') : '' }}" @error('payment_amount') aria-invalid="true" @enderror>
                                        </div>
                                        <div>
                                            <label for="ref-{{ $bundle->id }}" class="block text-[12.5px] font-medium mb-1">{{ __('owner.payment_reference') }}</label>
                                            <input id="ref-{{ $bundle->id }}" name="payment_reference" type="text" maxlength="120" class="input" value="{{ old('bundle_key') === $bundle->key ? old('payment_reference') : '' }}" @error('payment_reference') aria-invalid="true" @enderror>
                                        </div>
                                    </div>
                                    @if (old('bundle_key') === $bundle->key)
                                        @error('payment_amount')<p class="error">{{ $message }}</p>@enderror
                                        @error('payment_reference')<p class="error">{{ $message }}</p>@enderror
                                    @endif
                                    <label for="msg-{{ $bundle->id }}" class="block text-[12.5px] font-medium mb-1 mt-3">{{ __('owner.request_message') }}</label>
                                    <textarea id="msg-{{ $bundle->id }}" name="message" rows="2" maxlength="1000" class="input">{{ old('bundle_key') === $bundle->key ? old('message') : '' }}</textarea>
                                    <button type="submit" class="btn w-full mt-3">{{ __('owner.send_request') }}</button>
                                </form>
                            </details>
                            <p class="hint mt-0">{{ __('owner.request_how') }}</p>
                        @else
                            <p class="text-[13px] text-mute">{{ __('owner.ask_owner') }}</p>
                        @endif
                    @endif
                </div>
            </section>
        @empty
            <x-admin.empty :title="__('owner.no_bundles')" :text="__('owner.no_bundles_text')" />
        @endforelse
    </div>

    {{-- Demo: the website's sample-data demo in a same-origin frame. It runs entirely in the browser,
         has no session and never reads or writes this business. --}}
    <dialog class="demo-dialog" data-demo-dialog aria-labelledby="demo-dialog-title">
        <div class="flex items-center justify-between gap-4 px-5 py-3 border-b border-rule">
            <div class="min-w-0">
                <p id="demo-dialog-title" class="font-semibold text-[15px] truncate" data-demo-title></p>
                <p class="text-[12.5px] text-mute">{{ __('owner.demo_note') }}</p>
            </div>
            <form method="dialog"><button class="btn btn-quiet btn-sm" value="close">{{ __('owner.demo_close') }}</button></form>
        </div>
        <div class="relative flex-1 bg-paper">
            <p class="absolute inset-0 grid place-items-center text-mute text-[13px]" data-demo-loading>{{ __('astrea.loading') }}</p>
            <iframe class="relative w-full h-full" title="{{ __('owner.try_demo') }}" data-demo-frame
                    data-src-base="{{ route('site.demos') }}" data-lang="{{ $ar ? 'ar' : 'en' }}"
                    referrerpolicy="same-origin" loading="lazy"></iframe>
        </div>
    </dialog>
</x-layouts.owner>
