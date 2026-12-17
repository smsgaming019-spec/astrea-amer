<?php

namespace App\Services\System;

use App\Models\Backup;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Real, live checks for Super Admin → System health. Each: key, state (ok|warn|fail), detail. */
class HealthService
{
    public function checks(): array
    {
        return array_map(fn ($c) => ['key' => $c[0], 'state' => $c[1], 'detail' => $c[2]], [
            $this->database(),
            $this->migrations(),
            $this->scheduler(),
            $this->backup(),
            $this->queue(),
            $this->storage(),
            $this->disk(),
            $this->debug(),
            $this->https(),
            $this->mail(),
        ]);
    }

    public function facts(): array
    {
        return [
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'env' => app()->environment(),
            'db' => $this->dbVersion(),
            'url' => config('app.url'),
            'timezone' => config('app.timezone'),
        ];
    }

    private function database(): array
    {
        try {
            $t = microtime(true);
            DB::select('select 1');

            return ['database', 'ok', __('admin.health.db_ok', ['ms' => (int) round((microtime(true) - $t) * 1000)])];
        } catch (Throwable) {
            return ['database', 'fail', __('admin.health.db_fail')];
        }
    }

    private function migrations(): array
    {
        $files = collect(glob(database_path('migrations/*.php')))->map(fn ($f) => basename($f, '.php'));
        $ran = DB::table('migrations')->pluck('migration');
        $pending = $files->diff($ran)->count();

        return ['migrations', $pending ? 'fail' : 'ok', $pending ? __('admin.health.migrations_pending', ['n' => $pending]) : __('admin.health.migrations_ok')];
    }

    private function scheduler(): array
    {
        $last = Cache::get('astrea:scheduler:last_run');
        if (! $last) {
            return ['scheduler', 'fail', __('admin.health.scheduler_never')];
        }
        $at = Carbon::parse($last);

        return ['scheduler', $at->lt(now()->subMinutes(5)) ? 'fail' : 'ok', __('admin.health.scheduler_last', ['when' => $at->diffForHumans()])];
    }

    private function backup(): array
    {
        $last = Backup::query()->where('type', 'database')->where('status', 'done')->latest('started_at')->first();
        if (! $last) {
            return ['backup', 'fail', __('admin.health.backup_never')];
        }
        $stale = $last->started_at->lt(now()->subHours((int) config('astrea.backups.stale_hours')));
        $failed = Backup::query()->where('status', 'failed')->where('started_at', '>', $last->started_at)->exists();

        return ['backup', $stale || $failed ? 'warn' : 'ok', __('admin.health.backup_last', ['when' => $last->started_at->diffForHumans()]).($failed ? ' '.__('admin.health.backup_failed_since') : '')];
    }

    private function queue(): array
    {
        $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $waiting = Schema::hasTable('jobs') ? DB::table('jobs')->where('created_at', '<', now()->subMinutes(10)->getTimestamp())->count() : 0;

        return ['queue', $failed || $waiting ? 'warn' : 'ok', __('admin.health.queue', ['failed' => $failed, 'waiting' => $waiting])];
    }

    private function storage(): array
    {
        $paths = [storage_path('app/private'), storage_path('logs'), storage_path('framework/cache'), config('astrea.backups.path')];
        $bad = array_filter($paths, fn ($p) => is_dir($p) && ! is_writable($p));

        return ['storage', $bad ? 'fail' : 'ok', $bad ? __('admin.health.storage_fail') : __('admin.health.storage_ok')];
    }

    private function disk(): array
    {
        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());
        if (! $free || ! $total) {
            return ['disk', 'warn', __('admin.health.disk_unknown')];
        }
        $pct = $free / $total * 100;

        return ['disk', $pct < 10 ? 'fail' : ($pct < 20 ? 'warn' : 'ok'), __('admin.health.disk', ['free' => round($free / 1073741824, 1), 'pct' => (int) round($pct)])];
    }

    private function debug(): array
    {
        $prod = app()->environment('production');
        $debug = (bool) config('app.debug');

        return ['debug', $prod && $debug ? 'fail' : ($debug ? 'warn' : 'ok'), $debug ? __('admin.health.debug_on') : __('admin.health.debug_off')];
    }

    private function https(): array
    {
        $https = str_starts_with((string) config('app.url'), 'https://');

        return ['https', $https ? 'ok' : (app()->environment('production') ? 'fail' : 'warn'), $https ? __('admin.health.https_ok') : __('admin.health.https_off')];
    }

    private function mail(): array
    {
        $mailer = (string) config('mail.default');
        $real = ! in_array($mailer, ['log', 'array'], true);

        return ['mail', $real ? 'ok' : 'warn', $real ? __('admin.health.mail_ok', ['mailer' => $mailer]) : __('admin.health.mail_log')];
    }

    private function dbVersion(): string
    {
        try {
            return (string) (DB::selectOne('select version() as v')->v ?? '—');
        } catch (Throwable) {
            return '—';
        }
    }
}
