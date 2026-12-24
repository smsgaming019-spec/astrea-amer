<x-layouts.admin :title="__('admin.backups_title')" :purpose="__('admin.backups_purpose')">
    <div class="flex flex-wrap gap-3 mb-8">
        <x-admin.action :action="route('admin.system.backups.run')" :label="__('admin.backup_run_db')" primary><input type="hidden" name="type" value="database"></x-admin.action>
        <x-admin.action :action="route('admin.system.backups.run')" :label="__('admin.backup_run_files')"><input type="hidden" name="type" value="files"></x-admin.action>
    </div>

    @if ($backups->isEmpty())
        <x-admin.empty :title="__('admin.backups_empty')" :text="__('admin.backups_empty_text')" />
    @else
        <x-cards>
            @foreach ($backups as $b)
                <x-item :title="__('admin.backup_types.'.$b->type)" as="h2" :sub="'#'.$b->id" :figure="$b->size ? file_size($b->size) : '—'"
                    :facts="[__('admin.when') => fmt_date($b->started_at, true), __('admin.who') => $b->trigger?->name ?? __('admin.backup_scheduled')]">
                    <x-slot:status><span @class(['status', 'status-on' => $b->status === 'done', 'status-alert' => $b->status === 'running', 'status-danger' => $b->status === 'failed'])>{{ __('admin.backup_status.'.$b->status) }}</span></x-slot:status>
                    @if ($b->error)<p class="item__note is-alert">{{ $b->error }}</p>@endif
                    @if ($b->restored_at)<p class="item__note">{{ __('admin.backup_restored_at', ['when' => fmt_date($b->restored_at, true)]) }}</p>@endif
                    @if ($b->status === 'done' && ! $b->fileExists())<p class="item__note">{{ __('admin.backup_file_missing') }}</p>@endif
                    @if ($b->status === 'done' && $b->fileExists())
                        <x-slot:actions><a href="{{ route('admin.system.backups.download', $b) }}" class="btn btn-quiet btn-sm">{{ __('admin.backup_download') }}<span class="sr-only"> #{{ $b->id }}</span></a></x-slot:actions>
                    @endif
                </x-item>
            @endforeach
        </x-cards>
        <div class="mt-6">{{ $backups->links() }}</div>
    @endif

    <section class="mt-12 max-w-2xl">
        <h2 class="section-label mb-3">{{ __('admin.backup_how_title') }}</h2>
        <ul class="text-[13px] text-mute space-y-2 list-disc ps-5">
            <li>{{ __('admin.backup_how_schedule', ['days' => $keepDays]) }}</li>
            <li>{{ __('admin.backup_how_location') }} <code class="text-ink break-all">{{ $location }}</code></li>
            <li>{{ __('admin.backup_how_offsite') }}</li>
            <li>{{ __('admin.backup_how_restore') }} <code class="text-ink">php artisan astrea:backup:restore {{ __('admin.backup_number') }}</code></li>
        </ul>
    </section>
</x-layouts.admin>
