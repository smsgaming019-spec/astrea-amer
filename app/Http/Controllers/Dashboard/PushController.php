<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\PushMessage;
use App\Services\PageService;
use App\Services\Push\PushService;
use App\Support\CardDesign;
use App\Support\Contrast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Business owner: write a notification, choose its look, who gets it and when. The tenant scope keeps it to their own customers. */
class PushController extends Controller
{
    public function __construct(private PushService $push)
    {
    }

    public function index(Request $request, PageService $pages): View
    {
        $business = $request->user()->business()->first();

        return view('dashboard.loyalty.push', [
            'business' => $business,
            'available' => $this->push->available($business),
            'logo' => $pages->publishedBrand($business)['logo'],
            'counts' => collect(PushMessage::AUDIENCES)->mapWithKeys(fn ($a) => [$a => $this->push->targets($a)->count()]),
            'messages' => PushMessage::withCount(['deliveries as sent_count' => fn ($q) => $q->where('status', 'sent'), 'deliveries as opened_count' => fn ($q) => $q->whereNotNull('opened_at')])
                ->orderByDesc('send_at')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $business = $request->user()->business()->first();
        abort_unless($this->push->available($business), 403);
        $hex = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $data = $request->validate([
            'title' => ['required', 'string', 'max:60'],
            'body' => ['required', 'string', 'max:200'],
            'font' => ['required', Rule::in(array_keys(PushMessage::FONTS))],
            'background' => $hex, 'text' => $hex,
            'picture' => ['required', Rule::in(PushMessage::PICTURES)],
            'image' => ['nullable', 'required_unless:picture,none', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp'],
            'audience' => ['required', Rule::in(PushMessage::AUDIENCES)],
            'when' => ['required', Rule::in(['now', 'later'])],
            'date' => ['nullable', 'required_if:when,later', 'date_format:Y-m-d'],
            'time' => ['nullable', 'required_if:when,later', 'date_format:H:i'],
        ], ['image.required_unless' => __('push.owner.image_missing')]);
        if (Contrast::ratio($data['text'], $data['background']) < 4.5) {
            throw ValidationException::withMessages(['text' => __('push.owner.contrast')]);
        }

        $at = null;
        if ($data['when'] === 'later') {
            $at = Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['time'], $business->timezone)->startOfMinute()->utc();
            if ($at->lt(now()) || $at->gt(now()->addDays(60))) {
                throw ValidationException::withMessages(['date' => __('push.owner.time_wrong')]);
            }
        }
        $this->push->schedule($business, [
            'title' => $data['title'], 'body' => $data['body'], 'audience' => $data['audience'],
            'look' => ['font' => $data['font'], 'background' => strtolower($data['background']), 'text' => strtolower($data['text']), 'picture' => $data['picture']],
        ], $at, $data['picture'] === 'none' ? null : $request->file('image'), $request->user());

        if (! $at) {
            // Sent right after this page answers; the every-minute scheduler is the safety net.
            dispatch(fn () => app(PushService::class)->sendDue())->afterResponse();
        }

        return redirect()->route('dashboard.loyalty.push.index')->with('status', $at
            ? __('push.owner.scheduled', ['when' => fmt_date($at, true, $business->timezone)]) : __('push.owner.sending'));
    }

    public function cancel(Request $request, PushMessage $message): RedirectResponse
    {
        $ok = $this->push->cancel($message, $request->user());

        return back()->with('status', __($ok ? 'push.owner.cancelled' : 'push.owner.too_late'));
    }
}
