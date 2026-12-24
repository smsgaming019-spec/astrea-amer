<x-layouts.admin :title="__('admin.activity')" :purpose="__('admin.activity_purpose')">
    <form method="GET" class="flex flex-wrap gap-3 items-end mb-6">
        <x-admin.field name="action" :label="__('admin.action')" :value="$filters['action'] ?? ''" :options="['' => __('admin.all')] + $actions->mapWithKeys(fn ($a) => [$a => __('activity')[$a] ?? $a])->all()" class="py-1.5" />
        <x-admin.field name="business" :label="__('admin.business')" :value="$filters['business'] ?? ''" :options="['' => __('admin.all')] + $businessNames->all()" class="py-1.5" />
        <x-admin.field name="from" :label="__('admin.from')" type="date" :value="$filters['from'] ?? ''" class="py-1.5" />
        <x-admin.field name="to" :label="__('admin.to')" type="date" :value="$filters['to'] ?? ''" class="py-1.5" />
        <button type="submit" class="btn btn-quiet">{{ __('admin.filter') }}</button>
        @if (array_filter($filters))<a href="{{ route('admin.activity.index') }}" class="text-[13px] pb-2">{{ __('admin.clear') }}</a>@endif
    </form>

    @if ($logs->isEmpty())
        <x-admin.empty :title="__('admin.no_activity')" />
    @else
        <ul class="strips" role="list" data-cards>
            @foreach ($logs as $log)
                @php $known = __('activity')[$log->action] ?? null; @endphp
                <li class="strip">
                    <div class="strip__main">
                        <p class="strip__title">@if ($known){{ $known }}@else<code>{{ $log->action }}</code>@endif</p>
                        <p class="strip__sub">{{ $log->actor_user_id ? ($actorNames[$log->actor_user_id] ?? '#'.$log->actor_user_id) : __('admin.system') }}@if ($log->actor_role) ({{ __('admin.role.'.$log->actor_role) }})@endif @if ($log->business_id) · <bdi>{{ $businessNames[$log->business_id] ?? '—' }}</bdi>@endif</p>
                    </div>
                    <time class="strip__time" dir="ltr">{{ fmt_date($log->created_at, true) }}</time>
                    @if ($log->before || $log->after)
                        <details class="strip__more">
                            <summary>{{ __('admin.details') }}</summary>
                            @if ($log->before)<p>{{ __('admin.before') }}: {{ json_encode($log->before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</p>@endif
                            @if ($log->after)<p>{{ __('admin.after') }}: {{ json_encode($log->after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</p>@endif
                        </details>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $logs->links() }}</div>
    @endif
    <p class="hint mt-6">{{ __('admin.activity_note') }}</p>
</x-layouts.admin>
