<x-layouts.owner :title="__('owner.home_title', ['name' => auth()->user()->name])" :purpose="__('owner.home_purpose')">
    <div class="grid lg:grid-cols-[1fr_20rem] gap-12">
        <div class="space-y-12">
            @if ($onboarding)
                <section aria-labelledby="setup-title">
                    <div class="flex items-baseline justify-between border-b border-ink pb-2">
                        <h2 id="setup-title" class="section-label">{{ __('owner.setup_title') }}</h2>
                        <span class="text-[13px] tabular-nums">{{ __('owner.setup_progress', ['done' => $onboarding['done'], 'total' => $onboarding['total']]) }}</span>
                    </div>
                    <div class="h-[3px] bg-rule mt-0" aria-hidden="true">
                        <div class="h-full bg-signal transition-[width] duration-700" style="width: {{ $onboarding['total'] ? round($onboarding['done'] / $onboarding['total'] * 100) : 0 }}%"></div>
                    </div>
                    <ol class="mt-2">
                        @foreach ($onboarding['steps'] as $i => $step)
                            <li class="flex items-start gap-4 py-3 border-b border-rule">
                                <span @class(['mt-0.5 w-5 h-5 shrink-0 inline-flex items-center justify-center text-[11px] border', 'bg-ink text-paper border-ink' => $step['done'], 'border-ink/40 text-mute' => ! $step['done']]) aria-hidden="true">{{ $step['done'] ? '✓' : $i + 1 }}</span>
                                <div class="flex-1">
                                    <p @class(['text-[15px]', 'text-mute line-through decoration-rule' => $step['done']])>
                                        {{ __('owner.step.'.$step['key']) }}
                                        @if ($step['optional'])<span class="text-[12px] text-mute no-underline"> · {{ __('owner.optional') }}</span>@endif
                                    </p>
                                    @unless ($step['done'])<p class="text-[13px] text-mute mt-0.5">{{ __('owner.step_hint.'.$step['key']) }}</p>@endunless
                                </div>
                                <span class="sr-only">{{ $step['done'] ? __('owner.done') : __('owner.not_done') }}</span>
                                @unless ($step['done'])
                                    <a href="{{ $step['route'] }}" @class(['btn' => $onboarding['next']['key'] === $step['key'], 'text-[13px]' => $onboarding['next']['key'] !== $step['key']])>{{ $onboarding['next']['key'] === $step['key'] ? __('owner.continue') : __('owner.open') }}</a>
                                @endunless
                            </li>
                        @endforeach
                    </ol>
                    @if (! $onboarding['next'])
                        <p class="mt-4 text-[14px]">{{ __('owner.setup_complete') }}</p>
                    @endif
                </section>
            @endif

            <section aria-labelledby="recent-title">
                <h2 id="recent-title" class="section-label border-b border-ink pb-2">{{ __('owner.recent_notifications') }}</h2>
                @forelse ($notifications as $n)
                    <p @class(['py-3 border-b border-rule text-[14px]', 'font-medium' => ! $n->read_at])>
                        @include('dashboard._notification_text', ['n' => $n])
                        <span class="block text-[12px] text-mute">{{ fmt_date($n->created_at, true, $business->timezone) }}</span>
                    </p>
                @empty
                    <p class="py-3 text-[14px] text-mute">{{ __('owner.no_notifications') }}</p>
                @endforelse
            </section>
        </div>

        <aside class="contents lg:block lg:space-y-8">
            {{-- Plan and renewal date first, with the one action owners use most: Edit Website.
                 Plan details follow the billing permission, the button follows the website permission. --}}
            @php
                $seePlan = auth()->user()->hasBusinessPermission('billing.view');
                $canEdit = auth()->user()->hasBusinessPermission('page.edit');
            @endphp
            @if ($seePlan || $canEdit)
                <section class="panel order-first lg:order-none" aria-labelledby="home-plan-h">
                    @if ($seePlan)
                        <p class="section-label">{{ __('owner.your_plan') }}</p>
                        <h2 id="home-plan-h" class="text-[22px] font-semibold tracking-[-0.015em] mt-1">{{ $plan?->label ?? __('owner.no_plan_yet') }}</h2>
                        <p class="text-[13.5px] text-mute mt-1">
                            @if ($planSub?->status === 'grace')
                                {{ __('owner.plan_in_grace', ['date' => fmt_date($planSub->grace_ends_at, tz: $business->timezone)]) }}
                            @elseif ($planSub?->expires_at)
                                {{ __('owner.plan_renews', ['date' => fmt_date($planSub->expires_at, tz: $business->timezone)]) }}
                            @elseif ($planSub)
                                {{ __('owner.plan_no_end') }}
                            @else
                                {{ __('owner.home_no_plan') }}
                            @endif
                        </p>
                    @else
                        <h2 id="home-plan-h" class="section-label">{{ __('owner.my_website') }}</h2>
                    @endif
                    @if ($canEdit)
                        <a href="{{ route('dashboard.website.edit') }}" class="btn w-full justify-center mt-5" data-home-edit-website>{{ __('owner.edit_website') }}</a>
                    @endif
                    @if ($seePlan)
                        <div class="mt-4 grid gap-1 text-[13.5px]">
                            @if ($canEdit)<a href="{{ route('dashboard.website.edit') }}">{{ __('owner.my_website') }} <span class="arrow" aria-hidden="true">→</span></a>@endif
                            <a href="{{ route('dashboard.plans.index') }}">{{ __('owner.nav_plans') }} <span class="arrow" aria-hidden="true">→</span></a>
                            <a href="{{ route('dashboard.plans.index') }}#req-h">{{ __('owner.your_requests') }} <span class="arrow" aria-hidden="true">→</span></a>
                        </div>
                    @endif
                </section>
            @endif
            <section class="border-t border-ink pt-4">
                <h2 class="section-label mb-3">{{ __('owner.your_page') }}</h2>
                @if ($page?->published_version_id)
                    <p class="text-[13px] text-mute">{{ __('owner.page_live') }}</p>
                    <a href="{{ route('page.show', $business->slug) }}" target="_blank" rel="noopener" class="block mt-2 text-[14px] break-all">{{ route('page.show', $business->slug) }}</a>
                @else
                    <p class="text-[13px] text-mute">{{ __('owner.page_not_live') }}</p>
                @endif
            </section>
            {{-- How each bundle works: the self-playing demos, sample data only. --}}
            <section class="panel" aria-labelledby="how-bundles-h">
                <h2 id="how-bundles-h" class="font-semibold text-[15px]">{{ __('owner.how_bundles') }}</h2>
                <p class="text-[13px] text-mute mt-1 mb-3">{{ __('owner.how_bundles_text') }}</p>
                <ul class="space-y-2">
                    @foreach (\App\Support\PlanCatalog::plans()->filter(fn ($p) => isset(\App\Http\Controllers\Dashboard\PlanController::DEMOS[$p->key])) as $b)
                        <li><button type="button" class="btn btn-quiet w-full justify-between" data-demo-open="{{ \App\Http\Controllers\Dashboard\PlanController::DEMOS[$b->key] }}" data-demo-name="{{ $b->label }}" data-demo-tour="1" aria-haspopup="dialog"><span>{{ $b->label }}</span><span aria-hidden="true">▶</span></button></li>
                    @endforeach
                </ul>
            </section>
            @if (auth()->user()->isOwner())
                <section class="border-t border-rule pt-4 text-[13px] space-y-2">
                    <a href="{{ route('dashboard.profile.edit') }}" class="block">{{ __('owner.nav_profile') }}</a>
                    <a href="{{ route('account.security') }}" class="block">{{ __('owner.account_security') }}</a>
                </section>
            @endif
        </aside>
    </div>
    <x-demo.dialog />
</x-layouts.owner>
