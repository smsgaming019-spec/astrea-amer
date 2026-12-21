<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Poll;
use App\Services\Marketing\MarketingService;
use App\Services\Marketing\PollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Owner: customer polls (Growth). Results are private to the business. */
class PollController extends Controller
{
    public function __construct(private PollService $polls)
    {
    }

    public function index(Request $request): View
    {
        return view('dashboard.marketing.polls', [
            'business' => $this->business($request),
            'polls' => Poll::withCount('votes')->latest('id')->get(),
        ]);
    }

    public function form(Request $request, ?Poll $poll = null): View
    {
        $poll ??= (new Poll)->forceFill(['status' => 'draft', 'options' => [['en' => '', 'ar' => ''], ['en' => '', 'ar' => '']]]);

        return view('dashboard.marketing.poll-form', [
            'business' => $this->business($request),
            'poll' => $poll,
            'results' => $poll->exists ? $this->polls->results($poll) : null,
            'hasVotes' => $poll->exists && $poll->votes()->exists(),
        ]);
    }

    public function save(Request $request, ?Poll $poll = null): RedirectResponse
    {
        $data = $request->validate([
            'question_en' => ['nullable', 'string', 'max:160', 'required_without:question_ar'],
            'question_ar' => ['nullable', 'string', 'max:160'],
            'options' => ['required', 'array', 'max:'.Poll::MAX_OPTIONS],
            'options.*.en' => ['nullable', 'string', 'max:60'],
            'options.*.ar' => ['nullable', 'string', 'max:60'],
            'closes_at' => ['nullable', 'date_format:'.MarketingService::INPUT_FORMAT],
        ]);
        $saved = $this->polls->save($this->business($request), $poll, $data, $request->user());

        return redirect()->route('dashboard.marketing.polls.edit', $saved)->with('success', __('polls.saved'));
    }

    public function action(Request $request, Poll $poll, string $action): RedirectResponse
    {
        $this->polls->action($this->business($request), $poll, $action, $request->user());

        return redirect()->route('dashboard.marketing.polls.edit', $poll)->with('success', __('polls.'.$action.'_done'));
    }

    public function destroy(Request $request, Poll $poll): RedirectResponse
    {
        $this->polls->delete($this->business($request), $poll, $request->user());

        return redirect()->route('dashboard.marketing.polls')->with('success', __('polls.deleted'));
    }

    private function business(Request $request): Business
    {
        return $request->user()->business()->first();
    }
}
