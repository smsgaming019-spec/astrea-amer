<?php

namespace App\Console\Commands;

use App\Services\System\BackupService;
use Illuminate\Console\Command;

class RunBackup extends Command
{
    protected $signature = 'astrea:backup {type=database : database or files} {--prune : Also delete backups past the retention period}';

    protected $description = 'Create a database or files backup in the protected backup folder';

    public function handle(BackupService $backups): int
    {
        $type = $this->argument('type');
        if (! in_array($type, ['database', 'files'], true)) {
            $this->error('Type must be database or files.');

            return self::INVALID;
        }

        $backup = $backups->run($type);
        if ($backup->status !== 'done') {
            $this->error("Backup #{$backup->id} failed: {$backup->error}");

            return self::FAILURE;
        }
        $this->info("Backup #{$backup->id} done: {$backup->path} (".number_format($backup->size).' bytes, sha256 '.substr($backup->checksum, 0, 12).'…)');

        if ($this->option('prune')) {
            $this->line('Old backups removed: '.$backups->prune());
        }

        return self::SUCCESS;
    }
}
