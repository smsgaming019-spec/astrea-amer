<?php

namespace App\Console\Commands;

use App\Models\Backup;
use App\Services\System\BackupService;
use Illuminate\Console\Command;

/** Console-only restore: never reachable from the web. Takes a safety backup first. */
class RestoreBackup extends Command
{
    protected $signature = 'astrea:backup:restore {id : Backup number from Super Admin → Backups} {--force : Skip the typed confirmation (for scripted disaster recovery only)}';

    protected $description = 'Restore a database or files backup (asks for typed confirmation and takes a safety backup first)';

    public function handle(BackupService $backups): int
    {
        $backup = Backup::find($this->argument('id'));
        if (! $backup || $backup->status !== 'done') {
            $this->error('No finished backup with that number.');

            return self::FAILURE;
        }
        if (! $backups->verify($backup)) {
            $this->error('The backup file is missing or damaged (checksum mismatch). Nothing was changed.');

            return self::FAILURE;
        }

        $target = $backup->type === 'database'
            ? 'the database “'.config('database.connections.'.config('database.default').'.database').'”'
            : 'the upload folders';
        $this->warn("This replaces {$target} with backup #{$backup->id} from {$backup->started_at->toDateTimeString()} UTC.");
        $this->warn('Everything changed after that moment will be lost. A safety backup is taken first.');

        if (! $this->option('force') && $this->ask('Type RESTORE to continue') !== 'RESTORE') {
            $this->line('Cancelled. Nothing was changed.');

            return self::FAILURE;
        }

        $safety = $backups->run($backup->type);
        if ($safety->status !== 'done') {
            $this->error('Safety backup failed, restore stopped: '.$safety->error);

            return self::FAILURE;
        }
        $this->line("Safety backup #{$safety->id} taken.");

        $by = 'console:'.(get_current_user() ?: 'unknown');
        $backup->type === 'database' ? $backups->restoreDatabase($backup, $by) : $backups->restoreFiles($backup, $by);
        $this->info("Backup #{$backup->id} restored.");

        return self::SUCCESS;
    }
}
