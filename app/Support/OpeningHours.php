<?php

namespace App\Support;

use App\Models\Business;
use Carbon\CarbonImmutable;

/**
 * Weekly opening hours, stored on the business as {"1": ["09:00","18:00"], …} with ISO weekdays
 * (1 = Monday). A missing day is closed. Closing earlier than opening means after midnight; the same
 * time twice means open 24 hours. "Open now" uses the business's own time zone.
 */
final class OpeningHours
{
    /** Week order shown to people in Lebanon: Monday first. */
    public const DAYS = [1, 2, 3, 4, 5, 6, 7];

    /** @return array<int, array{0: string, 1: string}> */
    public static function of(Business $business): array
    {
        $out = [];
        foreach ((array) $business->opening_hours as $day => $slot) {
            if (in_array((int) $day, self::DAYS, true) && is_array($slot) && count($slot) === 2) {
                $out[(int) $day] = [(string) $slot[0], (string) $slot[1]];
            }
        }
        ksort($out);

        return $out;
    }

    /** @return array{open: bool, until: ?string, today: int} until = closing time, null when open 24 hours or closed */
    public static function now(Business $business, ?\DateTimeInterface $at = null): array
    {
        $hours = self::of($business);
        $local = CarbonImmutable::instance($at ?? now())->setTimezone($business->timezone ?: config('app.timezone'));

        // Today's slot, and yesterday's in case it runs past midnight.
        foreach ([$local, $local->subDay()] as $day) {
            $slot = $hours[$day->isoWeekday()] ?? null;
            if (! $slot) {
                continue;
            }
            $start = $day->setTimeFromTimeString($slot[0]);
            $end = $day->setTimeFromTimeString($slot[1]);
            if ($end <= $start) {
                $end = $end->addDay();
            }
            if ($local >= $start && $local < $end) {
                return ['open' => true, 'until' => $slot[0] === $slot[1] ? null : $slot[1], 'today' => $local->isoWeekday()];
            }
        }

        return ['open' => false, 'until' => null, 'today' => $local->isoWeekday()];
    }
}
