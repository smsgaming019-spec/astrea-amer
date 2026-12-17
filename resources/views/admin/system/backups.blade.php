<x-layouts.admin :title="__('admin.backups_title')" :purpose="__('admin.backups_purpose')">
    <div class="flex flex-wrap gap-3 mb-8">
        <x-admin.action :action="route('admin.system.backups.run')" :label="__('admin.backup_run_db')" primary><input type="hidden" name="type" value="database"></x-admin.action>
        <x-admin.action :action="route('admin.system.backups.run')" :label="__('admin.backup_run_files')"><input type="hidden" name="type" value="files"></x-admin.action>
    </div>

    @if ($backups->isEmpty())
        <x-admin.empty :title="__('admin.backups_empty')" :text="__('admin.backups_empty_text')" />
    @else
        <table class="table">
            <thead><tr><th>#</th><th>{{ __('admin.backup_type') }}</th><th>{{ __('admin.when') }}</th><th>{{ __('admin.backup_size') }}</th><th>{{ __('admin.who') }}</th><th>{{ __('admin.status_label') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($backups as $b)
                <tr>
                    <td class="tabular-nums">{{ $b->id }}</td>
                    <td>{{ __('admin.backup_types.'.$b->type) }}</td>
                    <td class="whitespace-nowrap tabular-nums">{{ fmt_date($b->started_at, true) }}</td>
                    <td class="tabular-nums">{{ $b->size ? file_size($b->size) : '—' }}</td>
                    <td>{{ $b->trigger?->name ?? __('admin.backup_scheduled') }}</td>
                    <td>
                        <span @class(['status', 'status-on' => $b->status === 'done', 'status-alert' => $b->status === 'running', 'status-danger' => $b->status === 'failed'])>{{ __('admin.backup_status.'.$b->status) }}</span>
                        @if ($b->error)<span class="block text-[11px] text-mute max-w-[18rem] break-words">{{ $b->error }}</span>@endif
                        @if ($b->restored_at)<span class="block text-[11px] text-mute">{{ __('admin.backup_restored_at', ['when' => fmt_date($b->restored_at, true)]) }}</span>@endif
                    </td>
                    <td class="text-end whitespace-nowrap">
                        @if ($b->status === 'done' && $b->fileExists())
                            <a href="{{ route('admin.system.backups.download', $b) }}" class="text-[13px]">{{ __('admin.backup_download') }}</a>
                        @elseif ($b->status === 'done')
                            <span class="text-[12px] text-mute">{{ __('admin.backup_file_missing') }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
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
