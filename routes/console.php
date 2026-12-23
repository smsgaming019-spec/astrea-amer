<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

// Requires the scheduler to run every minute in production (see DEPLOYMENT.md).
Schedule::command('astrea:subscriptions:sweep')->hourly()->withoutOverlapping();

// Customer notifications: each one goes out in the minute its owner chose.
Schedule::command('astrea:push:send')->everyMinute()->withoutOverlapping(15);

// Backups: database every night, uploads every week, old backups pruned (retention in config/astrea.php).
Schedule::command('astrea:backup database --prune')->dailyAt('03:00')->withoutOverlapping();
Schedule::command('astrea:backup files')->weeklyOn(0, '03:30')->withoutOverlapping();

// Data retention: delete records older than 12 months (owner decision 2026-12-17).
Schedule::command('astrea:retention:prune')->dailyAt('04:00')->withoutOverlapping();

// Heartbeat shown on Super Admin → System health, so a stopped scheduler is noticed.
Schedule::call(fn () => Cache::forever('astrea:scheduler:last_run', now()->toIso8601String()))->everyMinute()->name('astrea:heartbeat');
