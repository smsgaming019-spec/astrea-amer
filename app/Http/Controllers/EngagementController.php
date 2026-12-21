<?php

namespace App\Http\Controllers;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Page;
use App\Models\PageVersion;
use App\Services\Engagement\EngagementService;
use App\Services\Loyalty\LoyaltyService;
use App\Services\Marketing\PollService;
use App\Services\PageService;
use App\Services\Tracking\VisitRecorder;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bundle Three, customer side: Google review link, satisfaction survey, monthly draw.
 * Each is 404 unless the business is active and has that feature. The draw never asks about, links to or checks
 * a review; the review link never promises anything in return.
 */
class EngagementController extends Controller
{
    private const DEVICE_COOKIE = 'astrea_dev';

    public function __construct(private TenantContext $tenant, private EngagementService $engagement)
    {
    }

    /** Tracked redirect to the business's Google review page. */
    public function review(Request $request, string $slug, VisitRecorder $recorder): RedirectResponse
    {
        $business = $this->business($slug, 'google_review');
        $url = $this->engagement->settings($business)->google_review_url;
        abort_if(! $url || ! EngagementService::isGoogleReviewUrl($url), 404);

        $recorder->clickUrl($request, $business, 'google_review', $url);

        return redirect()->away($url)->setStatusCode(302)->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function survey(Request $request, string $slug): Response
    {
        $business = $this->business($slug, 'survey');
        $this->locale($request, $business);
        $survey = $this->engagement->survey($business);
        abort_if(! $survey->is_active || empty($survey->questions), 404);
        $this->device($request);

        return $this->noStore(response()->view('public.engagement.survey', $this->brand($business) + ['survey' => $survey, 'done' => session('survey_done')]));
    }

    public function submitSurvey(Request $request, string $slug): RedirectResponse
    {
        $business = $this->business($slug, 'survey');
        $this->locale($request, $business);
        $survey = $this->engagement->survey($business);
        abort_if(! $survey->is_active || empty($survey->questions), 404);
        if (filled($request->input('website'))) { // bots fill hidden fields; act as if saved
            return back()->with('survey_done', 'saved');
        }
        $request->validate(['answers' => ['nullable', 'array', 'max:'.\App\Models\Survey::MAX_QUESTIONS], 'answers.*' => ['nullable', 'string', 'max:500']]);

        $result = $this->engagement->submitSurvey($business, $survey, (array) $request->input('answers', []), $this->deviceHash($request, $business));

        return redirect()->route('engagement.survey', ['slug' => $business->slug, 'lang' => app()->getLocale()])->with('survey_done', $result);
    }

    /** The business's open poll. Customers see a thank-you after voting, never the totals. */
    public function poll(Request $request, string $slug, PollService $polls): Response
    {
        $business = $this->business($slug, 'polls');
        $this->locale($request, $business);
        $poll = $polls->current($business);
        $this->device($request);

        return $this->noStore(response()->view('public.engagement.poll', $this->brand($business) + ['poll' => $poll, 'done' => session('poll_done')]));
    }

    public function votePoll(Request $request, string $slug, PollService $polls): RedirectResponse
    {
        $business = $this->business($slug, 'polls');
        $this->locale($request, $business);
        $back = route('engagement.poll', ['slug' => $business->slug, 'lang' => app()->getLocale()]);
        $poll = $polls->current($business);
        abort_if(! $poll || (int) $request->input('poll') !== $poll->id, 404); // closed meanwhile, or an old form
        if (filled($request->input('website'))) { // bots fill hidden fields; act as if counted
            return redirect($back)->with('poll_done', 'voted');
        }
        $data = $request->validate(['option' => ['required', 'integer', 'min:0', 'max:'.(count($poll->options) - 1)]], ['option.required' => __('polls.pick_one')]);

        return redirect($back)->with('poll_done', $polls->vote($business, $poll, (int) $data['option'], $this->deviceHash($request, $business)));
    }

    public function draw(Request $request, string $slug): Response
    {
        $business = $this->business($slug, 'monthly_draw');
        $this->locale($request, $business);
        $draw = $this->engagement->currentDraw($business);
        $this->device($request);

        return $this->noStore(response()->view('public.engagement.draw', $this->brand($business) + [
            'draw' => $draw,
            'monthLabel' => $draw->monthLabel(),
            'result' => session('draw_result'),
        ]));
    }

    public function enterDraw(Request $request, string $slug): RedirectResponse
    {
        $business = $this->business($slug, 'monthly_draw');
        $this->locale($request, $business);
        $back = route('engagement.draw', ['slug' => $business->slug, 'lang' => app()->getLocale()]);
        if (filled($request->input('website'))) {
            return redirect($back)->with('draw_result', 'joined');
        }
        $request->merge(['phone' => LoyaltyService::normalizePhone((string) $request->input('phone'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'consent' => ['accepted'],
        ], [], ['name' => __('engagement.public.name_attr'), 'phone' => __('engagement.public.phone_attr')]);

        $result = $this->engagement->enter($business, trim(strip_tags($data['name'])), $data['phone'], $this->deviceHash($request, $business));

        return redirect($back)->with('draw_result', $result);
    }

    private function business(string $slug, string $feature): Business
    {
        $business = $this->tenant->asPlatform(fn () => Business::where('slug', $slug)->first());
        abort_if(! $business || $business->status !== BusinessStatus::Active || ! $this->engagement->enabled($business, $feature), 404);

        return $business;
    }

    private function locale(Request $request, Business $business): void
    {
        $lang = $request->query('lang');
        app()->setLocale(in_array($lang, ['en', 'ar'], true) ? $lang : (in_array($business->default_locale, ['en', 'ar'], true) ? $business->default_locale : 'en'));
    }

    private function device(Request $request): string
    {
        $id = (string) $request->cookie(self::DEVICE_COOKIE);
        if (! preg_match('/^[A-Za-z0-9]{40}$/', $id)) {
            $id = Str::random(40);
            Cookie::queue(self::DEVICE_COOKIE, $id, 60 * 24 * 730, null, null, null, true, false, 'lax');
        }

        return $id;
    }

    private function deviceHash(Request $request, Business $business): string
    {
        return EngagementService::deviceHash($business, $this->device($request));
    }

    private function brand(Business $business): array
    {
        $settings = $this->tenant->forBusiness($business->id, function () use ($business) {
            $page = Page::where('business_id', $business->id)->first();

            return $page?->published_version_id ? (PageVersion::find($page->published_version_id)?->settings ?? []) : [];
        });

        return [
            'business' => $business,
            'colors' => ($settings['colors'] ?? []) + PageService::DEFAULT_COLORS,
            'logo' => $settings['logo'] ?? null,
        ];
    }

    private function noStore(Response $response): Response
    {
        return $response->header('Cache-Control', 'no-store');
    }
}
