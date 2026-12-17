<?php

namespace App\Services\Engagement;

use App\Models\Business;
use App\Models\Draw;
use App\Models\DrawEntry;
use App\Models\EngagementSetting;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EntitlementService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Bundle Three: Google review link, satisfaction survey, monthly draw.
 *
 * Honesty rules (REQUIREMENTS.md): reviews are never rewarded, never filtered (no "only happy customers go to
 * Google"), never claimed to be verified. The draw is completely independent of reviews and of the survey —
 * no code path or table connects them.
 */
class EngagementService
{
    /** Google-owned hosts a review link may point to. */
    public const REVIEW_HOSTS = ['google.com', 'g.page', 'goo.gl', 'g.co'];

    public const ENTRIES_PER_DEVICE = 3;

    public function __construct(private AuditLogger $audit, private TenantContext $tenant, private EntitlementService $entitlements)
    {
    }

    public function enabled(Business $business, string $feature): bool
    {
        return $this->entitlements->isEnabled($business, $feature);
    }

    /* ───────────── Settings / review link ───────────── */

    public function settings(Business $business): EngagementSetting
    {
        return $this->tenant->forBusiness($business->id, function () use ($business) {
            $s = EngagementSetting::find($business->id);
            if (! $s) {
                $s = new EngagementSetting;
                $s->forceFill(['business_id' => $business->id, 'show_review_card' => true, 'show_survey_card' => true, 'show_draw_card' => true]);
                try {
                    $s->save();
                } catch (UniqueConstraintViolationException) {
                    $s = EngagementSetting::findOrFail($business->id);
                }
            }

            return $s;
        });
    }

    public static function isGoogleReviewUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        $host = strtolower($parts['host']);
        foreach (self::REVIEW_HOSTS as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return true;
            }
        }
        // Country domains of Google (google.com.lb, google.co.uk, google.ae…)
        return (bool) preg_match('/(^|\.)google\.(com?\.)?[a-z]{2,3}$/', $host);
    }

    public function saveSettings(Business $business, array $data, User $actor): EngagementSetting
    {
        return $this->tenant->forBusiness($business->id, function () use ($business, $data, $actor) {
            $s = $this->settings($business);
            $before = $s->only(['google_review_url', 'show_review_card', 'show_survey_card', 'show_draw_card']);
            $s->forceFill(array_intersect_key($data, $before))->save();
            $this->audit->log('engagement.settings_updated', $s, $before, $s->only(array_keys($before)), $actor, $business->id);

            return $s;
        });
    }

    /**
     * What the public page shows for Bundle Three. Read-only (no rows are created on a page view).
     *
     * @return array{review: bool, survey: bool, draw: bool, prize: ?string}
     */
    public function publicCards(Business $business): array
    {
        $review = $this->enabled($business, 'google_review');
        $survey = $this->enabled($business, 'survey');
        $draw = $this->enabled($business, 'monthly_draw');
        if (! $review && ! $survey && ! $draw) {
            return ['review' => false, 'survey' => false, 'draw' => false, 'prize' => null];
        }

        return $this->tenant->forBusiness($business->id, function () use ($business, $review, $survey, $draw) {
            $s = EngagementSetting::find($business->id);
            $row = $survey ? Survey::first() : null;
            $current = $draw ? Draw::where('month', $this->month($business))->first() : null;

            return [
                'review' => $review && ($s?->show_review_card ?? true) && $s?->google_review_url && self::isGoogleReviewUrl($s->google_review_url),
                'survey' => $survey && ($s?->show_survey_card ?? true) && (! $row || ($row->is_active && ! empty($row->questions))),
                'draw' => $draw && ($s?->show_draw_card ?? true) && (! $current || $current->status === 'open'),
                'prize' => $current?->prize,
            ];
        });
    }

    /* ───────────── Survey ───────────── */

    public function survey(Business $business): Survey
    {
        return $this->tenant->forBusiness($business->id, function () use ($business) {
            $survey = Survey::first();
            if (! $survey) {
                $survey = new Survey;
                $survey->forceFill(['business_id' => $business->id, 'is_active' => true, 'questions' => self::defaultQuestions()]);
                try {
                    $survey->save();
                } catch (UniqueConstraintViolationException) {
                    $survey = Survey::firstOrFail();
                }
            }

            return $survey;
        });
    }

    public static function defaultQuestions(): array
    {
        return [
            ['id' => 'q1', 'type' => 'rating', 'text_en' => 'How was your visit today?', 'text_ar' => 'كيف كانت زيارتك اليوم؟', 'options_en' => [], 'options_ar' => [], 'required' => true],
            ['id' => 'q2', 'type' => 'text', 'text_en' => 'What could we do better?', 'text_ar' => 'ما الذي يمكننا تحسينه؟', 'options_en' => [], 'options_ar' => [], 'required' => false],
        ];
    }

    /** @param list<array> $questions already validated */
    public function saveSurvey(Business $business, array $questions, bool $active, User $actor): Survey
    {
        return $this->tenant->forBusiness($business->id, function () use ($business, $questions, $active, $actor) {
            $survey = $this->survey($business);
            $before = ['questions' => $survey->questions, 'is_active' => $survey->is_active];
            // A question keeps its id (and so its results) while its type stays the same.
            $existing = collect($survey->questions)->keyBy('id');
            $clean = [];
            foreach (array_values($questions) as $i => $q) {
                $options = fn (string $k) => array_values(array_slice(array_filter(array_map(fn ($o) => trim((string) $o), $q[$k] ?? []), 'strlen'), 0, Survey::MAX_OPTIONS));
                $keep = isset($q['id']) && ($existing[$q['id']]['type'] ?? null) === $q['type'];
                $clean[] = [
                    'id' => $keep ? $q['id'] : 'q'.($i + 1).'_'.Str::lower(Str::random(6)),
                    'type' => $q['type'],
                    'text_en' => $q['text_en'] ?? null,
                    'text_ar' => $q['text_ar'] ?? null,
                    'options_en' => $q['type'] === 'choice' ? $options('options_en') : [],
                    'options_ar' => $q['type'] === 'choice' ? $options('options_ar') : [],
                    'required' => (bool) ($q['required'] ?? false),
                ];
            }
            $survey->forceFill(['questions' => $clean, 'is_active' => $active])->save();
            $this->audit->log('survey.updated', $survey, $before, ['questions' => count($clean), 'is_active' => $active], $actor, $business->id);

            return $survey;
        });
    }

    /**
     * Store one answer set. Returns 'saved' or 'already' (one per phone per day).
     *
     * @param  array<string, mixed>  $input  question id => value
     */
    public function submitSurvey(Business $business, Survey $survey, array $input, string $deviceHash): string
    {
        $answers = [];
        $rating = null;
        $errors = [];
        foreach ($survey->questions as $q) {
            $value = $input[$q['id']] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            if ($value === '' || $value === null) {
                if ($q['required']) {
                    $errors['answers.'.$q['id']] = __('engagement.public.required');
                }

                continue;
            }
            if ($q['type'] === 'rating') {
                if (! in_array((int) $value, [1, 2, 3, 4, 5], true) || (string) (int) $value !== (string) $value) {
                    $errors['answers.'.$q['id']] = __('engagement.public.required');

                    continue;
                }
                $value = (int) $value;
                $rating ??= $value;
            } elseif ($q['type'] === 'choice') {
                $count = count($q['options_en'] ?: $q['options_ar']);
                if (! ctype_digit((string) $value) || (int) $value >= $count) {
                    $errors['answers.'.$q['id']] = __('engagement.public.required');

                    continue;
                }
                $value = (int) $value;
            } else {
                $value = mb_substr((string) $value, 0, 500);
            }
            // Keep a copy of the question so later edits never change what this customer answered.
            $answers[] = ['id' => $q['id'], 'type' => $q['type'], 'text_en' => $q['text_en'], 'text_ar' => $q['text_ar'], 'options_en' => $q['options_en'], 'options_ar' => $q['options_ar'], 'value' => $value];
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        if (! $answers) {
            throw ValidationException::withMessages(['answers' => __('engagement.public.empty')]);
        }

        return $this->tenant->forBusiness($business->id, function () use ($business, $survey, $answers, $rating, $deviceHash) {
            $r = new SurveyResponse;
            $r->forceFill([
                'business_id' => $business->id, 'survey_id' => $survey->id, 'answers' => $answers, 'rating' => $rating,
                'device_hash' => $deviceHash, 'local_date' => now($business->timezone)->toDateString(), 'submitted_at' => now(),
            ]);
            try {
                $r->save();
            } catch (UniqueConstraintViolationException) {
                return 'already';
            }

            return 'saved';
        });
    }

    /* ───────────── Monthly draw ───────────── */

    public function month(Business $business, ?\DateTimeInterface $at = null): string
    {
        return \Carbon\Carbon::instance($at ?? now())->setTimezone($business->timezone)->format('Y-m');
    }

    public function currentDraw(Business $business): Draw
    {
        return $this->tenant->forBusiness($business->id, function () use ($business) {
            $month = $this->month($business);
            $draw = Draw::where('month', $month)->first();
            if (! $draw) {
                // Carry last month's prize text forward as a starting point.
                $last = Draw::orderByDesc('month')->first();
                $draw = new Draw;
                $draw->forceFill(['business_id' => $business->id, 'month' => $month, 'status' => 'open', 'prize_en' => $last?->prize_en, 'prize_ar' => $last?->prize_ar]);
                try {
                    $draw->save();
                } catch (UniqueConstraintViolationException) {
                    $draw = Draw::where('month', $month)->firstOrFail();
                }
            }

            return $draw;
        });
    }

    /** Returns 'joined' | 'already' | 'closed' | 'device_limit'. */
    public function enter(Business $business, string $name, string $phone, string $deviceHash): string
    {
        $draw = $this->currentDraw($business);

        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $draw, $name, $phone, $deviceHash) {
            $d = Draw::whereKey($draw->id)->lockForUpdate()->firstOrFail();
            if ($d->status !== 'open') {
                return 'closed';
            }
            if (DrawEntry::where('draw_id', $d->id)->where('phone', $phone)->exists()) {
                return 'already';
            }
            if (DrawEntry::where('draw_id', $d->id)->where('device_hash', $deviceHash)->count() >= self::ENTRIES_PER_DEVICE) {
                return 'device_limit';
            }
            $e = new DrawEntry;
            $e->forceFill(['business_id' => $business->id, 'draw_id' => $d->id, 'name' => $name, 'phone' => $phone, 'device_hash' => $deviceHash, 'created_at' => now()]);
            try {
                $e->save();
            } catch (UniqueConstraintViolationException) {
                return 'already';
            }

            return 'joined';
        }));
    }

    public function savePrize(Business $business, Draw $draw, ?string $en, ?string $ar, User $actor): void
    {
        $this->tenant->forBusiness($business->id, function () use ($business, $draw, $en, $ar, $actor) {
            $before = $draw->only(['prize_en', 'prize_ar']);
            $draw->forceFill(['prize_en' => $en, 'prize_ar' => $ar])->save();
            $this->audit->log('draw.prize_updated', $draw, $before, $draw->only(['prize_en', 'prize_ar']), $actor, $business->id);
        });
    }

    /**
     * Pick a winner at random on the server (random_int, row-locked). Closes the month's entries.
     * $again = the current winner could not be reached: they are passed over and a new winner is picked.
     */
    public function pick(Business $business, Draw $draw, User $actor, bool $again = false): Draw
    {
        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $draw, $actor, $again) {
            $d = Draw::whereKey($draw->id)->lockForUpdate()->firstOrFail();
            $expected = $again ? 'drawn' : 'open';
            if ($d->status !== $expected) {
                throw ValidationException::withMessages(['draw' => __('engagement.owner.draw_state_changed')]);
            }
            if ($again && $d->winner_entry_id) {
                DrawEntry::whereKey($d->winner_entry_id)->update(['passed_over_at' => now()]);
            }
            $eligible = DrawEntry::where('draw_id', $d->id)->whereNull('passed_over_at')->orderBy('id')->pluck('id');
            if ($eligible->isEmpty()) {
                throw ValidationException::withMessages(['draw' => __('engagement.owner.no_eligible')]);
            }
            $winner = $eligible[random_int(0, $eligible->count() - 1)];
            $before = $d->only(['status', 'winner_entry_id']);
            $d->forceFill(['status' => 'drawn', 'winner_entry_id' => $winner, 'entries_at_draw' => $eligible->count(), 'drawn_by' => $actor->id, 'drawn_at' => now()])->save();
            $this->audit->log($again ? 'draw.picked_again' : 'draw.picked', $d, $before, ['winner_entry_id' => $winner, 'eligible_entries' => $eligible->count()], $actor, $business->id);

            return $d;
        }));
    }

    public function confirm(Business $business, Draw $draw, User $actor): Draw
    {
        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $draw, $actor) {
            $d = Draw::whereKey($draw->id)->lockForUpdate()->firstOrFail();
            if ($d->status !== 'drawn') {
                throw ValidationException::withMessages(['draw' => __('engagement.owner.draw_state_changed')]);
            }
            $d->forceFill(['status' => 'confirmed', 'confirmed_by' => $actor->id, 'confirmed_at' => now()])->save();
            $this->audit->log('draw.confirmed', $d, ['status' => 'drawn'], ['status' => 'confirmed', 'winner_entry_id' => $d->winner_entry_id], $actor, $business->id);

            return $d;
        }));
    }

    /** Per-business hash of the long-lived device cookie (never the raw value). */
    public static function deviceHash(Business $business, string $cookieId): string
    {
        return hash_hmac('sha256', $business->id.'|engagement|'.$cookieId, (string) config('app.key'));
    }
}
