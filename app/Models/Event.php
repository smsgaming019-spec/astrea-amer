<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A timed event (Happy Hour, Black Friday…). While live, the page shows its banner with a countdown.
 * It can repeat weekly: on chosen days between two times (business timezone), inside its start → end period.
 */
class Event extends Model
{
    use BelongsToBusiness;

    public const TYPES = ['happy_hour', 'black_friday', 'christmas', 'new_year', 'ramadan', 'valentines', 'halloween', 'holiday', 'anniversary', 'custom'];

    public const MAX_ITEMS = 6;

    protected $guarded = ['*'];

    /** Set by the page composer: when the current live window ends (not stored). */
    public ?\Carbon\CarbonInterface $liveEndsAt = null;

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(EventOffer::class)->orderBy('sort');
    }

    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    public function getLabelAttribute(): string
    {
        $ar = app()->getLocale() === 'ar';

        return (string) ($ar ? ($this->name_ar ?: $this->name_en) : ($this->name_en ?: $this->name_ar));
    }

    public function getBannerAttribute(): ?string
    {
        $ar = app()->getLocale() === 'ar';

        return ($ar ? ($this->banner_ar ?: $this->banner_en) : ($this->banner_en ?: $this->banner_ar)) ?: null;
    }

    /** @return list<int> ISO weekdays (1 = Monday … 7 = Sunday); empty = no weekly repeat. */
    public function repeatDays(): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $this->repeat_days)), fn ($d) => $d >= 1 && $d <= 7));
    }

    public function repeats(): bool
    {
        return ($this->repeatDays() !== [] || $this->monthDays() !== []) && $this->daily_start && $this->daily_end;
    }

    /** @return list<int> days of the month (1–31) of a monthly event; a month without that day is skipped. */
    public function monthDays(): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $this->repeat_month_days)), fn ($d) => $d >= 1 && $d <= 31));
    }

    /** none | daily | weekly | monthly */
    public function repeatMode(): string
    {
        return match (true) {
            ! $this->repeats() => 'none',
            $this->monthDays() !== [] => 'monthly',
            count($this->repeatDays()) === 7 => 'daily',
            default => 'weekly',
        };
    }

    private function runsOn(\Carbon\CarbonImmutable $localDay): bool
    {
        return $this->monthDays() !== [] ? in_array($localDay->day, $this->monthDays(), true) : in_array($localDay->isoWeekday(), $this->repeatDays(), true);
    }

    /**
     * The live window that contains $at, in UTC, or null. A one-off event is live from starts_at to ends_at.
     * A weekly event (Happy Hour) is live on its days between daily_start and daily_end in the business's
     * timezone, inside the period starts_at → ends_at. A window may cross midnight (e.g. 22:00 → 01:00);
     * it then belongs to the day it starts on.
     *
     * @return array{0: \Carbon\CarbonInterface, 1: \Carbon\CarbonInterface}|null
     */
    public function windowAt(string $tz, ?\DateTimeInterface $at = null): ?array
    {
        $at = \Carbon\CarbonImmutable::instance($at ?? now());
        if ($this->status !== 'active' || $this->starts_at > $at || $this->ends_at <= $at) {
            return null;
        }
        if (! $this->repeats()) {
            return [$this->starts_at, $this->ends_at];
        }
        $local = $at->setTimezone($tz);
        // Today's window, and yesterday's in case it runs past midnight.
        foreach ([$local, $local->subDay()] as $day) {
            [$start, $end] = $this->windowOn($day, $tz);
            if ($start <= $at && $end > $at && $this->runsOn($day)) {
                return [$start, $end->min($this->ends_at)];
            }
        }

        return null;
    }

    /** The next start of a weekly event after $at (within its period), for "next Happy Hour" texts. */
    public function nextStart(string $tz, ?\DateTimeInterface $at = null): ?\Carbon\CarbonInterface
    {
        if ($this->status !== 'active' || ! $this->repeats()) {
            return null;
        }
        $at = \Carbon\CarbonImmutable::instance($at ?? now());
        $local = $at->setTimezone($tz);
        for ($i = 0; $i <= 62; $i++) {
            $day = $local->addDays($i);
            [$start] = $this->windowOn($day, $tz);
            if ($start > $at && $this->runsOn($day) && $start >= $this->starts_at && $start < $this->ends_at) {
                return $start;
            }
        }

        return null;
    }

    /** @return array{0: \Carbon\CarbonImmutable, 1: \Carbon\CarbonImmutable} the day's window in UTC */
    private function windowOn(\Carbon\CarbonImmutable $localDay, string $tz): array
    {
        $date = $localDay->format('Y-m-d');
        $start = \Carbon\CarbonImmutable::parse($date.' '.substr((string) $this->daily_start, 0, 5), $tz);
        $end = \Carbon\CarbonImmutable::parse($date.' '.substr((string) $this->daily_end, 0, 5), $tz);
        if ($end <= $start) {
            $end = $end->addDay();
        }

        return [$start->utc(), $end->utc()];
    }

    public function isInWindow(?\DateTimeInterface $at = null, ?string $tz = null): bool
    {
        return $this->windowAt($tz ?? config('app.timezone'), $at) !== null;
    }
}
