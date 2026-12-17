<?php

use Carbon\CarbonInterface;

if (! function_exists('fmt_date')) {
    /** Date (and optional time) shown in the given timezone, or the platform timezone. */
    function fmt_date(?CarbonInterface $date, bool $time = false, ?string $tz = null): string
    {
        if (! $date) {
            return '—';
        }

        return $date->copy()->setTimezone($tz ?? config('app.timezone'))->format($time ? 'Y-m-d H:i' : 'Y-m-d');
    }
}

if (! function_exists('fmt_money')) {
    function fmt_money(mixed $amount, ?string $currency): string
    {
        return number_format((float) $amount, 2).' '.$currency;
    }
}

if (! function_exists('status_class')) {
    /** Visual mark for a status word: on / off / alert. */
    function status_class(?string $status): string
    {
        return match ($status) {
            'active', 'approved', 'paid', 'issued' => 'status-on',
            'suspended', 'grace', 'pending', 'rejected', 'partial', 'lost' => 'status-alert',
            default => 'status-off',
        };
    }
}
