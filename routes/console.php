<?php

use Illuminate\Support\Facades\Schedule;

// Requires the scheduler to run every minute in production (see DEPLOYMENT.md).
Schedule::command('astrea:subscriptions:sweep')->hourly()->withoutOverlapping();
