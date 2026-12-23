<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Draw;
use App\Models\DrawEntry;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Services\Engagement\EngagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Bundle Three in the owner dashboard: Google review link, survey (questions + results), monthly draw.
 * Feature locks and permissions are route middleware; the tenant scope keeps everything inside the business.
 */
class EngagementController extends Controller
{
    public function __construct(private EngagementService $engagement)
    {
    }

    /* ───────────── Google review link ───────────── */

    public function reviews(Request $request): View
    {
        $business = $this->business($request);
        $settings = $this->engagement->settings($business);

        return view('dashboard.engagement.reviews', [
            'business' => $business,
            'settings' => $settings,
            'clicks30' => \App\Models\LinkClick::where('link_type', 'google_review')->whereNull('page_link_id')->where('clicked_at', '>=', now()->subDays(30))->count(),
        ]);
    }

    public function saveReviews(Request $request): RedirectResponse
    {
        $business = $this->business($request);
        $data = $request->validate([
            'google_review_url' => ['nullable', 'string', 'max:500', 'url:https', function ($attr, $value, $fail) {
                if ($value && ! EngagementService::isGoogleReviewUrl($value)) {
                    $fail(__('engagement.owner.not_google'));
                }
            }],
            'show_review_card' => ['nullable', 'boolean'],
        ]);
        $this->engagement->saveSettings($business, [
            'google_review_url' => $data['google_review_url'] ?? null,
            'show_review_card' => (bool) ($data['show_review_card'] ?? false),
        ], $request->user());

        return back()->with('success', __('engagement.owner.saved'));
    }

    /* ───────────── Survey ───────────── */

    public function survey(Request $request): View
    {
        $business = $this->business($request);
        $survey = $this->engagement->survey($business);
        // Optional period (business days). No dates = everything that is kept.
        $date = fn (string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query($k)) && strtotime((string) $request->query($k)) ? (string) $request->query($k) : null;
        [$from, $to] = [$date('from'), $date('to')];
        $responses = SurveyResponse::where('survey_id', $survey->id)
            ->when($from, fn ($q) => $q->where('local_date', '>=', $from))
            ->when($to, fn ($q) => $q->where('local_date', '<=', $to));

        // Summary from real answers only. Rating = first 1–5 question of each answer set.
        $ratings = (clone $responses)->whereNotNull('rating')->selectRaw('rating, count(*) as n')->groupBy('rating')->pluck('n', 'rating');
        $rated = $ratings->sum();

        // Counts per option for choice questions that still exist (matched by question id).
        $choices = [];
        foreach ($survey->questions as $q) {
            if ($q['type'] === 'choice') {
                $choices[$q['id']] = array_fill(0, count($q['options_en'] ?: $q['options_ar']), 0);
            }
        }
        if ($choices) {
            (clone $responses)->select(['answers'])->orderBy('id')->chunk(500, function ($rows) use (&$choices) {
                foreach ($rows as $row) {
                    foreach ($row->answers as $a) {
                        if (isset($choices[$a['id']][$a['value']]) && $a['type'] === 'choice') {
                            $choices[$a['id']][$a['value']]++;
                        }
                    }
                }
            });
        }

        return view('dashboard.engagement.survey', [
            'business' => $business,
            'survey' => $survey,
            'from' => $from,
            'to' => $to,
            'total' => (clone $responses)->count(),
            'last30' => (clone $responses)->where('submitted_at', '>=', now()->subDays(30))->count(),
            'ratings' => $ratings,
            'rated' => $rated,
            'average' => $rated ? round($ratings->map(fn ($n, $r) => $n * $r)->sum() / $rated, 1) : null,
            'choices' => $choices,
            'latest' => (clone $responses)->orderByDesc('submitted_at')->orderByDesc('id')->paginate(20)->withQueryString(),
            'canEdit' => $request->user()->isOwner(),
            'showCard' => $this->engagement->settings($business)->show_survey_card,
        ]);
    }

    public function surveyForm(Request $request): View
    {
        $business = $this->business($request);

        return view('dashboard.engagement.survey-form', ['business' => $business, 'survey' => $this->engagement->survey($business), 'showCard' => $this->engagement->settings($business)->show_survey_card]);
    }

    public function saveSurvey(Request $request): RedirectResponse
    {
        $business = $this->business($request);
        $request->validate([
            'q' => ['required', 'array', 'max:'.Survey::MAX_QUESTIONS],
            'q.*.id' => ['nullable', 'string', 'max:20'],
            'q.*.type' => ['required', Rule::in(Survey::TYPES)],
            'q.*.text_en' => ['nullable', 'string', 'max:160'],
            'q.*.text_ar' => ['nullable', 'string', 'max:160'],
            'q.*.options_en' => ['nullable', 'string', 'max:600'],
            'q.*.options_ar' => ['nullable', 'string', 'max:600'],
            'q.*.required' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'show_survey_card' => ['nullable', 'boolean'],
        ]);

        $lines = fn (?string $v) => array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $v)), 'strlen'));
        $questions = [];
        $errors = [];
        foreach ((array) $request->input('q') as $i => $q) {
            $en = trim((string) ($q['text_en'] ?? ''));
            $ar = trim((string) ($q['text_ar'] ?? ''));
            if ($en === '' && $ar === '') {
                continue; // empty row
            }
            $row = ['id' => $q['id'] ?? null, 'type' => $q['type'], 'text_en' => $en ?: null, 'text_ar' => $ar ?: null, 'required' => (bool) ($q['required'] ?? false),
                'options_en' => $lines($q['options_en'] ?? null), 'options_ar' => $lines($q['options_ar'] ?? null)];
            if ($row['type'] === 'choice') {
                $n = max(count($row['options_en']), count($row['options_ar']));
                if ($n < 2 || $n > Survey::MAX_OPTIONS) {
                    $errors["q.$i.options_en"] = __('engagement.owner.options_count', ['max' => Survey::MAX_OPTIONS]);
                } elseif ($row['options_en'] && $row['options_ar'] && count($row['options_en']) !== count($row['options_ar'])) {
                    $errors["q.$i.options_ar"] = __('engagement.owner.options_match');
                }
                // Fill a missing language with the other so both lists line up.
                $row['options_en'] = $row['options_en'] ?: $row['options_ar'];
                $row['options_ar'] = $row['options_ar'] ?: $row['options_en'];
            }
            $questions[] = $row;
        }
        if (! $questions) {
            $errors['q'] = __('engagement.owner.one_question');
        }
        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        $this->engagement->saveSurvey($business, $questions, $request->boolean('is_active'), $request->user());
        $this->engagement->saveSettings($business, ['show_survey_card' => $request->boolean('show_survey_card')], $request->user());

        return redirect()->route('dashboard.engagement.survey')->with('success', __('engagement.owner.saved'));
    }

    /* ───────────── Monthly draw ───────────── */

    public function draw(Request $request): View
    {
        $business = $this->business($request);
        $current = $this->engagement->currentDraw($business);

        return view('dashboard.engagement.draw', [
            'business' => $business,
            'current' => $current,
            'showCard' => $this->engagement->settings($business)->show_draw_card,
            'history' => Draw::withCount('entries')->with('winner')->where('id', '!=', $current->id)->orderByDesc('month')->limit(24)->get(),
            'currentCount' => $current->entries()->count(),
        ]);
    }

    public function drawMonth(Request $request, Draw $draw): View
    {
        $business = $this->business($request);

        return view('dashboard.engagement.draw-month', [
            'business' => $business,
            'draw' => $draw->load('winner'),
            'entries' => DrawEntry::where('draw_id', $draw->id)->orderByDesc('created_at')->paginate(50),
            'eligible' => DrawEntry::where('draw_id', $draw->id)->whereNull('passed_over_at')->count(),
            'wheel' => $this->wheel($draw),
            'spin' => (bool) session('spin'),
            'isCurrent' => $draw->month === $this->engagement->month($business),
        ]);
    }

    public function saveDrawSettings(Request $request, Draw $draw): RedirectResponse
    {
        $business = $this->business($request);
        $data = $request->validate([
            'prize_en' => ['nullable', 'string', 'max:120'],
            'prize_ar' => ['nullable', 'string', 'max:120'],
            'show_draw_card' => ['nullable', 'boolean'],
        ]);
        $this->engagement->savePrize($business, $draw, $data['prize_en'] ?? null, $data['prize_ar'] ?? null, $request->user());
        if ($request->has('card')) {
            $this->engagement->saveSettings($business, ['show_draw_card' => $request->boolean('show_draw_card')], $request->user());
        }

        return back()->with('success', __('engagement.owner.saved'));
    }

    public function drawAction(Request $request, Draw $draw, string $action): RedirectResponse
    {
        $business = $this->business($request);
        match ($action) {
            'pick' => $this->engagement->pick($business, $draw, $request->user()),
            'again' => $this->engagement->pick($business, $draw, $request->user(), true),
            'confirm' => $this->engagement->confirm($business, $draw, $request->user()),
        };

        return redirect()->route('dashboard.engagement.draw.month', $draw)
            ->with('success', __('engagement.owner.done_'.$action))
            ->with('spin', in_array($action, ['pick', 'again'], true));
    }

    /**
     * Names shown on the wheel (shortened, up to 12). The winner was already chosen on the server;
     * the wheel only shows it. Returns [labels, winnerIndex].
     */
    private function wheel(Draw $draw): array
    {
        if (! $draw->winner_entry_id) {
            return [[], null];
        }
        $others = DrawEntry::where('draw_id', $draw->id)->where('id', '!=', $draw->winner_entry_id)->whereNull('passed_over_at')
            ->inRandomOrder()->limit(11)->pluck('name')->all();
        $winner = DrawEntry::find($draw->winner_entry_id);
        $short = fn (?string $n) => mb_strimwidth(trim((string) $n), 0, 14, '…');
        $labels = array_map($short, $others);
        $index = count($labels) ? random_int(0, count($labels)) : 0;
        array_splice($labels, $index, 0, [$short($winner?->name)]);

        return [$labels, $index];
    }

    private function business(Request $request): Business
    {
        return $request->user()->business()->first();
    }
}
