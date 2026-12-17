<x-layouts.admin :title="__('admin.activity')" :purpose="__('admin.activity_purpose')">
    <form method="GET" class="flex flex-wrap gap-3 items-end mb-6">
        <x-admin.field name="action" :label="__('admin.action')" :value="$filters['action'] ?? ''" :options="['' => __('admin.all')] + $actions->combine($actions)->all()" class="py-1.5" />
        <x-admin.field name="business" :label="__('admin.business')" :value="$filters['business'] ?? ''" :options="['' => __('admin.all')] + $businessNames->all()" class="py-1.5" />
        <x-admin.field name="from" :label="__('admin.from')" type="date" :value="$filters['from'] ?? ''" class="py-1.5" />
        <x-admin.field name="to" :label="__('admin.to')" type="date" :value="$filters['to'] ?? ''" class="py-1.5" />
        <button type="submit" class="btn btn-quiet">{{ __('admin.filter') }}</button>
        @if (array_filter($filters))<a href="{{ route('admin.activity.index') }}" class="text-[13px] pb-2">{{ __('admin.clear') }}</a>@endif
    </form>

    @if ($logs->isEmpty())
        <x-admin.empty :title="__('admin.no_activity')" />
    @else
        <table class="table">
            <thead><tr><th>{{ __('admin.when') }}</th><th>{{ __('admin.action') }}</th><th>{{ __('admin.who') }}</th><th>{{ __('admin.business') }}</th><th>{{ __('admin.details') }}</th></tr></thead>
            <tbody>
            @foreach ($logs as $log)
                <tr>
                    <td class="whitespace-nowrap tabular-nums">{{ fmt_date($log->created_at, true) }}</td>
                    <td><code>{{ $log->action }}</code></td>
                    <td>{{ $log->actor_user_id ? ($actorNames[$log->actor_user_id] ?? '#'.$log->actor_user_id) : __('admin.system') }}<span class="block text-mute text-[11px]">{{ $log->actor_role ? __('admin.role.'.$log->actor_role) : '' }}</span></td>
                    <td>{{ $log->business_id ? ($businessNames[$log->business_id] ?? '—') : '—' }}</td>
                    <td class="text-[12px] text-mute max-w-[26rem] break-words">
                        @if ($log->before)<span class="block">{{ __('admin.before') }}: {{ json_encode($log->before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</span>@endif
                        @if ($log->after)<span class="block">{{ __('admin.after') }}: {{ json_encode($log->after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</span>@endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-6">{{ $logs->links() }}</div>
    @endif
    <p class="hint mt-6">{{ __('admin.activity_note') }}</p>
</x-layouts.admin>
