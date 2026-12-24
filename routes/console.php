<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

// Requires the scheduler to run every minute in production (see DEPLOYMENT.md).
// Commands run inside the scheduler's own process: shared hosting blocks proc_open, which
// Schedule::command() needs to start a second one.
$run = fn (string $command) => Schedule::call(fn () => Artisan::call($command))->name($command);

$run('astrea:subscriptions:sweep')->hourly()->withoutOverlapping();

// Customer notifications: each one goes out in the minute its owner chose.
$run('astrea:push:send')->everyMinute()->withoutOverlapping(15);

// Backups: database every night, uploads every week, old backups pruned (retention in config/astrea.php).
$run('astrea:backup database --prune')->dailyAt('03:00')->withoutOverlapping();
$run('astrea:backup files')->weeklyOn(0, '03:30')->withoutOverlapping();

// Old records are kept: nothing deletes them automatically (owner decision 2026-12-24).

// Heartbeat shown on Super Admin → System health, so a stopped scheduler is noticed.
Schedule::call(fn () => Cache::forever('astrea:scheduler:last_run', now()->toIso8601String()))->everyMinute()->name('astrea:heartbeat');
