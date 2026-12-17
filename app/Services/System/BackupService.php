<?php

namespace App\Services\System;

use App\Models\Backup;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Database and file backups, kept in a protected folder outside the web root.
 * Database: mysqldump → gzip. Files: zip of the upload folders. Each backup is checksummed (sha256).
 * Restores run only from the server console (astrea:backup:restore) after typed confirmation.
 */
class BackupService
{
    public function __construct(private AuditLogger $audit) {}

    public function root(): string
    {
        $root = rtrim(config('astrea.backups.path'), '\\/');
        if (! is_dir($root)) {
            mkdir($root, 0700, true);
        }
        // Belt and braces in case the folder ever ends up under a web root.
        if (! is_file($root.'/.htaccess')) {
            file_put_contents($root.'/.htaccess', "Require all denied\nDeny from all\n");
        }

        return $root;
    }

    public function run(string $type, ?User $actor = null): Backup
    {
        if (! in_array($type, Backup::TYPES, true)) {
            throw new RuntimeException('Unknown backup type.');
        }

        $backup = new Backup;
        $backup->forceFill(['type' => $type, 'status' => 'running', 'started_at' => now(), 'triggered_by' => $actor?->id])->save();

        $name = $type.'-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).($type === 'database' ? '.sql.gz' : '.zip');
        $path = $this->root().DIRECTORY_SEPARATOR.$name;

        try {
            $type === 'database' ? $this->dumpDatabase($path) : $this->zipFiles($path);
            clearstatcache(true, $path);
            $backup->forceFill([
                'path' => $name, 'size' => filesize($path), 'checksum' => hash_file('sha256', $path),
                'status' => 'done', 'finished_at' => now(),
            ])->save();
        } catch (Throwable $e) {
            @unlink($path);
            $backup->forceFill(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 480), 'finished_at' => now()])->save();
        }

        $this->audit->log('backup.'.($backup->status === 'done' ? 'created' : 'failed'), $backup, after: [
            'type' => $type, 'size' => $backup->size, 'error' => $backup->error,
        ], actor: $actor);

        return $backup;
    }

    /** Deletes successful backups older than keep_days (always keeps the newest keep_min of each type) and old failed rows. */
    public function prune(): int
    {
        $removed = 0;
        $cutoff = now()->subDays(max(1, (int) config('astrea.backups.keep_days')));

        foreach (Backup::TYPES as $type) {
            $keep = Backup::query()->where('type', $type)->where('status', 'done')
                ->latest('started_at')->limit((int) config('astrea.backups.keep_min'))->pluck('id');

            Backup::query()->where('type', $type)->where('started_at', '<', $cutoff)->whereNotIn('id', $keep)
                ->each(function (Backup $b) use (&$removed) {
                    if ($b->fileExists()) {
                        unlink($b->absolutePath());
                    }
                    $b->delete();
                    $removed++;
                });
        }

        if ($removed) {
            $this->audit->log('backup.pruned', null, after: ['removed' => $removed]);
        }

        return $removed;
    }

    public function verify(Backup $backup): bool
    {
        return $backup->status === 'done' && $backup->fileExists()
            && hash_equals((string) $backup->checksum, hash_file('sha256', $backup->absolutePath()));
    }

    /** Restores a database backup into the configured database. Console only; caller confirms first. */
    public function restoreDatabase(Backup $backup, string $by): void
    {
        if ($backup->type !== 'database' || ! $this->verify($backup)) {
            throw new RuntimeException('Backup missing or damaged (checksum mismatch).');
        }

        $sql = tempnam($this->root(), 'restore');
        $in = gzopen($backup->absolutePath(), 'rb');
        $out = fopen($sql, 'wb');
        while (! gzeof($in)) {
            fwrite($out, gzread($in, 1 << 20));
        }
        gzclose($in);
        fclose($out);

        try {
            $this->withCredentials(function (string $defaults) use ($sql) {
                $db = config('database.connections.'.config('database.default'));
                $result = Process::timeout(1800)->env($this->processEnv())->input(fopen($sql, 'rb'))->run([
                    config('astrea.backups.mysql'), '--defaults-extra-file='.$defaults, $db['database'],
                ]);
                if ($result->failed()) {
                    throw new RuntimeException('Restore failed: '.Str::limit(trim($result->errorOutput()), 300));
                }
            });
        } finally {
            @unlink($sql);
        }

        DB::reconnect();
        $this->markRestored($backup, $by);
    }

    /** Restores a files backup over the upload folders (existing files with the same name are replaced). */
    public function restoreFiles(Backup $backup, string $by): void
    {
        if ($backup->type !== 'files' || ! $this->verify($backup)) {
            throw new RuntimeException('Backup missing or damaged (checksum mismatch).');
        }
        $zip = new ZipArchive;
        if ($zip->open($backup->absolutePath()) !== true) {
            throw new RuntimeException('Cannot open the backup archive.');
        }
        $allowed = config('astrea.backups.folders');
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', $zip->getNameIndex($i));
            // Zip-slip protection: only known folders, no parent references.
            if (str_contains($name, '..') || ! in_array(explode('/', $name)[0], $allowed, true)) {
                $zip->close();
                throw new RuntimeException('Unexpected path in archive: '.$name);
            }
        }
        $zip->extractTo(config('astrea.backups.files_root'));
        $zip->close();
        $this->markRestored($backup, $by);
    }

    private function markRestored(Backup $backup, string $by): void
    {
        $backup->forceFill(['restored_at' => now(), 'restored_by' => Str::limit($by, 120, '')])->save();
        $this->audit->log('backup.restored', $backup, after: ['type' => $backup->type, 'by' => $by]);
    }

    private function dumpDatabase(string $path): void
    {
        $db = config('database.connections.'.config('database.default'));
        if (! in_array($db['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Database backups need MySQL/MariaDB.');
        }

        $sql = $path.'.tmp';
        try {
            $this->withCredentials(function (string $defaults) use ($db, $sql) {
                $result = Process::timeout(1800)->env($this->processEnv())->run([
                    config('astrea.backups.mysqldump'), '--defaults-extra-file='.$defaults,
                    '--single-transaction', '--routines', '--no-tablespaces', '--skip-comments',
                    '--default-character-set=utf8mb4', '--result-file='.$sql, $db['database'],
                ]);
                if ($result->failed()) {
                    throw new RuntimeException('mysqldump failed: '.Str::limit(trim($result->errorOutput()), 300));
                }
            });
            if (! is_file($sql) || filesize($sql) === 0) {
                throw new RuntimeException('mysqldump produced no output.');
            }

            $in = fopen($sql, 'rb');
            $out = gzopen($path, 'wb6');
            while (! feof($in)) {
                gzwrite($out, fread($in, 1 << 20));
            }
            fclose($in);
            gzclose($out);
        } finally {
            @unlink($sql);
        }
    }

    private function zipFiles(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot create the archive.');
        }
        $base = rtrim(config('astrea.backups.files_root'), '\\/');
        $count = 0;
        foreach (config('astrea.backups.folders') as $folder) {
            $dir = $base.DIRECTORY_SEPARATOR.$folder;
            if (! is_dir($dir)) {
                continue;
            }
            $zip->addEmptyDir($folder);
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file->isFile()) {
                    $rel = $folder.'/'.str_replace('\\', '/', substr($file->getPathname(), strlen($dir) + 1));
                    $zip->addFile($file->getPathname(), $rel);
                    $count++;
                }
            }
        }
        $zip->setArchiveComment('ASTREA files backup, '.$count.' files, '.now()->toIso8601String());
        $zip->close();
    }

    /**
     * Windows needs SYSTEMROOT for networking in child processes (missing under `php artisan serve`,
     * error 10106). Harmless elsewhere.
     */
    private function processEnv(): array
    {
        return PHP_OS_FAMILY === 'Windows'
            ? ['SYSTEMROOT' => getenv('SYSTEMROOT') ?: (getenv('WINDIR') ?: 'C:\\Windows')]
            : [];
    }

    /** Passes DB credentials through a private temporary options file, never on the command line. */
    private function withCredentials(callable $fn): void
    {
        $db = config('database.connections.'.config('database.default'));
        $file = tempnam($this->root(), 'cnf');
        @chmod($file, 0600);
        $quote = fn ($v) => '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $v).'"';
        file_put_contents($file, "[client]\nuser=".$quote($db['username'])."\npassword=".$quote($db['password'])
            ."\nhost=".$quote($db['host'])."\nport=".(int) $db['port']."\n");
        try {
            $fn($file);
        } finally {
            @unlink($file);
        }
    }
}
