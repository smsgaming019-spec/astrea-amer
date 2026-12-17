<?php

namespace App\Support;

/** "2d 03:04:05" / "03:04:05" — same format as resources/js/page.js, so the first paint matches the live ticker. */
class Countdown
{
    public static function format(int $seconds, string $daysLabel = 'd'): string
    {
        $seconds = max(0, $seconds);
        $d = intdiv($seconds, 86400);
        $h = intdiv($seconds % 86400, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;
        $clock = sprintf('%02d:%02d:%02d', $h, $m, $s);

        return $d > 0 ? $d.$daysLabel.' '.$clock : $clock;
    }
}
