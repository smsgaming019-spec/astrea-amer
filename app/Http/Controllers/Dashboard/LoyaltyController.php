<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Concerns\SendsQrImage;
use App\Http\Controllers\Controller;
use App\Models\LoyaltyClaim;
use App\Models\FraudFlag;
use App\Models\LoyaltyCustomer;
use App\Models\LoyaltyReward;
use App\Models\LoyaltySetting;
use App\Models\LoyaltyVisit;
use App\Models\NfcCard;
use App\Models\Prize;
use App\Models\RedemptionCode;
use App\Services\AuditLogger;
use App\Services\Loyalty\LoyaltyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Bundle One in the owner dashboard. Tenant scope keeps every query inside the signed-in business. */
class LoyaltyController extends Controller
{
    use SendsQrImage;

    private const PERMISSIONS = ['customers.view', 'customers.reset_pin', 'redemptions.redeem', 'prizes.manage', 'fraud.review'];

    public function __construct(private LoyaltyService $loyalty, private AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isOwner() || collect(self::PERMISSIONS)->contains(fn ($p) => $user->hasBusinessPermission($p)), 403);
        $business = $user->business()->first();
        $today = now()->setTimezone($business->timezone)->toDateString();

        return view('dashboard.loyalty.index', [
            'business' => $business,
            'qr' => $user->isOwner() ? $this->loyalty->ensureLoyaltyQr($business) : null,
            'cards' => NfcCard::where('purpose', 'loyalty')->where('status', 'active')->count(),
            'stats' => [
                'customers' => LoyaltyCustomer::count(),
                'today' => LoyaltyVisit::whereDate('local_date', $today)->count(),
                'waiting' => LoyaltyReward::where('status', 'awaiting_choice')->count(),
                'unredeemed' => RedemptionCode::where('status', 'issued')->count(),
                'flags' => FraudFlag::where('status', 'open')->count(),
            ],
            'prizesOk' => $this->prizesTotal() === 10000,
            'games' => $this->loyalty->games($business),
            'settings' => $this->loyalty->settings($business),
        ]);
    }

    public function customers(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $filter = $request->query('filter');
        $customers = LoyaltyCustomer::query()
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', '%'.addcslashes($q, '%_\\').'%')->orWhere('phone', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->when($filter === 'locked', fn ($b) => $b->where('locked_until', '>', now()))
            ->when($filter === 'blocked', fn ($b) => $b->where('status', 'blocked'))
            ->when($filter === 'reward', fn ($b) => $b->whereHas('rewards', fn ($r) => $r->where('status', 'awaiting_choice')))
            ->withMax('visits', 'visited_at')
            ->orderByDesc('registered_at')->paginate(30)->withQueryString();

        return view('dashboard.loyalty.customers', ['customers' => $customers, 'q' => $q, 'filter' => $filter, 'business' => $request->user()->business()->first(), 'total' => LoyaltyCustomer::count()]);
    }

    /** The whole customer list as an Excel file. Personal data: the owner only, and every download is logged. */
    public function customersFile(Request $request, AuditLogger $audit): Response
    {
        abort_unless($request->user()->isOwner(), 403);
        $business = $request->user()->business()->first();
        $o = fn (string $k) => __('loyalty.owner.'.$k);
        $date = fn ($d) => $d ? \Carbon\Carbon::parse($d)->setTimezone($business->timezone)->format('Y-m-d') : '';
        $rows = [[$o('name'), $o('phone'), $o('registered'), $o('counter'), $o('total_visits'), $o('last_visit')]];
        LoyaltyCustomer::query()->withCount('visits')->withMax('visits', 'visited_at')->orderByDesc('id')->chunk(500, function ($chunk) use (&$rows, $date) {
            foreach ($chunk as $c) {
                $rows[] = [$c->name, $c->phone, $date($c->registered_at), $c->progress()[1].'/'.LoyaltyCustomer::VISITS_PER_REWARD, $c->visits_count, $date($c->visits_max_visited_at)];
            }
        });
        $audit->log('loyalty.customers_downloaded', $business, after: ['customers' => count($rows) - 1], actor: $request->user(), businessId: $business->id);

        return response(\App\Support\Xlsx::make($rows, $o('nav.customers'), app()->getLocale() === 'ar'), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$business->slug.'-customers-'.now()->setTimezone($business->timezone)->format('Y-m-d').'.xlsx"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function customer(Request $request, LoyaltyCustomer $customer): View
    {
        return view('dashboard.loyalty.customer', [
            'customer' => $customer,
            'business' => $request->user()->business()->first(),
            'summary' => $this->loyalty->summary($customer),
            'visits' => $customer->visits()->orderByDesc('visited_at')->limit(200)->get(),
            'rewards' => $customer->rewards()->with('prize', 'code')->orderByDesc('id')->get(),
            'devices' => $customer->devices()->count(),
            'flags' => FraudFlag::where('loyalty_customer_id', $customer->id)->orderByDesc('id')->limit(20)->get(),
        ]);
    }

    public function resetPin(Request $request, LoyaltyCustomer $customer): RedirectResponse
    {
        $pin = $this->loyalty->resetPin($customer, $request->user());

        // Shown once, to the person at the counter. Never stored in plain text.
        return back()->with('temporary_pin', $pin);
    }

    public function block(Request $request, LoyaltyCustomer $customer): RedirectResponse
    {
        $data = $request->validate(['blocked' => ['required', 'boolean']]);
        $this->loyalty->setBlocked($customer, (bool) $data['blocked'], $request->user());

        return back()->with('status', __($data['blocked'] ? 'loyalty.owner.blocked_done' : 'loyalty.owner.unblocked_done'));
    }

    public function prizes(Request $request): View
    {
        return view('dashboard.loyalty.prizes', [
            'prizes' => Prize::where('is_active', true)->orWhere('probability_bp', '>', 0)->orderBy('sort')->get(),
            'business' => $request->user()->business()->first(),
        ]);
    }

    public function savePrizes(Request $request): RedirectResponse
    {
        $rows = collect($request->input('prizes', []))->filter(fn ($r) => filled($r['name_en'] ?? null) || filled($r['name_ar'] ?? null))->values()->all();
        $request->merge(['prizes' => $rows]);
        $data = $request->validate([
            'prizes' => ['array', 'max:'.Prize::MAX],
            'prizes.*.id' => ['nullable', 'integer'],
            'prizes.*.name_en' => ['nullable', 'string', 'max:80', 'required_without:prizes.*.name_ar'],
            'prizes.*.name_ar' => ['nullable', 'string', 'max:80'],
            'prizes.*.probability' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'prizes.*.stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'prizes.*.is_no_prize' => ['nullable', 'boolean'],
            'prizes.*.is_active' => ['nullable', 'boolean'],
        ], [], ['prizes.*.probability' => __('loyalty.owner.probability')]);

        $active = collect($data['prizes'] ?? [])->filter(fn ($r) => ! empty($r['is_active']));
        $total = (int) $active->sum(fn ($r) => (int) round(((float) $r['probability']) * 100));
        if ($active->isNotEmpty() && $total !== 10000) {
            throw ValidationException::withMessages(['prizes' => __('loyalty.owner.total_must_be_100', ['total' => number_format($total / 100, 2)])]);
        }
        $ids = collect($data['prizes'] ?? [])->pluck('id')->filter();
        abort_if($ids->isNotEmpty() && Prize::whereIn('id', $ids)->count() !== $ids->unique()->count(), 404); // only this business's prizes

        $this->loyalty->savePrizes($request->user()->business()->first(), $data['prizes'] ?? [], $request->user());

        return redirect()->route('dashboard.loyalty.prizes')->with('status', __('loyalty.owner.prizes_saved'));
    }

    /** Cashier: waiting purchases, check a customer, hand over a prize. */
    public function redeemForm(Request $request): View
    {
        $business = $request->user()->business()->first();
        $check = null;
        if ($request->filled('phone')) {
            $phone = LoyaltyService::normalizePhone((string) $request->query('phone'));
            $customer = LoyaltyCustomer::where('phone', $phone)->first();
            $check = $customer ? ['customer' => $customer, 'summary' => $this->loyalty->summary($customer), 'history' => $this->loyalty->history($customer, 7)] : 'unknown';
        }

        return view('dashboard.loyalty.redeem', [
            'recent' => RedemptionCode::with('reward.prize', 'reward.customer', 'redeemer')->where('status', 'redeemed')->orderByDesc('redeemed_at')->limit(20)->get(),
            'claims' => $this->loyalty->pendingClaims($business),
            'check' => $check,
            'business' => $business,
        ]);
    }

    /** The waiting list alone, for the screen's automatic refresh. */
    public function claims(Request $request): View
    {
        return view('dashboard.loyalty._claims', ['claims' => $this->loyalty->pendingClaims($request->user()->business()->first()), 'business' => $request->user()->business()->first()]);
    }

    public function confirmClaim(Request $request, LoyaltyClaim $claim): RedirectResponse
    {
        $result = $this->loyalty->confirm($request->user()->business()->first(), $claim, $request->user());
        $max = LoyaltyCustomer::VISITS_PER_REWARD;
        $status = $result['status'] === 'confirmed' && ($result['visits'] ?? 0) === $max ? 'confirmed_reward' : $result['status'];

        return $this->cashierScreen($request)->with(in_array($result['status'], ['confirmed'], true) ? 'success' : 'error', __('loyalty.owner.claim_status.'.$status, [
            'name' => $claim->customer?->name, 'n' => $result['visits'] ?? 0, 'max' => $max,
        ]));
    }

    public function rejectClaim(Request $request, LoyaltyClaim $claim): RedirectResponse
    {
        $done = $this->loyalty->reject($request->user()->business()->first(), $claim, $request->user());

        return $this->cashierScreen($request)->with($done ? 'success' : 'error', __('loyalty.owner.claim_status.'.($done ? 'rejected' : 'decided')));
    }

    public function redeem(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $result = $this->loyalty->redeem($data['code'], $request->user());

        return $this->cashierScreen($request)->with('redeem_result', [
            'status' => $result['status'],
            'code' => $result['code']?->code,
            'prize' => $result['code']?->reward?->prize?->label,
            'customer' => $result['code']?->reward?->customer?->name,
            'at' => $result['code']?->redeemed_at?->toIso8601String(),
        ]);
    }

    /** Back to the screen the press came from: the dashboard or the staff phone page. */
    private function cashierScreen(Request $request): RedirectResponse
    {
        return redirect()->route($request->input('screen') === 'staff' ? 'staff.home' : 'dashboard.loyalty.redeem');
    }

    public function review(Request $request): View
    {
        $status = in_array($request->query('status'), ['open', 'dismissed', 'confirmed'], true) ? $request->query('status') : 'open';

        return view('dashboard.loyalty.review', [
            'flags' => FraudFlag::with('customer')->where('status', $status)->orderByDesc('id')->paginate(30)->withQueryString(),
            'status' => $status,
            'business' => $request->user()->business()->first(),
        ]);
    }

    public function decideFlag(Request $request, FraudFlag $flag): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['dismissed', 'confirmed'])], 'block' => ['nullable', 'boolean']]);
        abort_if($flag->status !== 'open', 409);
        $flag->forceFill(['status' => $data['decision'], 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()])->save();
        $this->audit->log('loyalty.flag_'.$data['decision'], $flag, ['status' => 'open'], ['status' => $data['decision']], $request->user());
        if ($data['decision'] === 'confirmed' && ! empty($data['block']) && $flag->customer) {
            $this->loyalty->setBlocked($flag->customer, true, $request->user());
        }

        return back()->with('status', __('loyalty.owner.flag_saved'));
    }

    public function settings(Request $request): View
    {
        $business = $request->user()->business()->first();

        return view('dashboard.loyalty.settings', ['settings' => $this->loyalty->settings($business), 'business' => $business]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'strictness' => ['required', Rule::in(LoyaltySetting::STRICTNESS)],
            'token_ttl_seconds' => ['required', 'integer', 'between:30,60'],
            'pin_lock_minutes' => ['required', 'integer', 'between:1,60'],
            'max_accounts_per_device' => ['required', 'integer', 'between:1,10'],
            'location_check' => ['nullable', 'boolean'],
            'latitude' => ['nullable', 'required_if:location_check,1', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_if:location_check,1', 'numeric', 'between:-180,180'],
            'radius_m' => ['required', 'integer', 'between:30,5000'],
        ]);
        $data['location_check'] = (bool) ($data['location_check'] ?? false);
        $business = $request->user()->business()->first();
        $this->loyalty->saveSettings($this->loyalty->settings($business), $data, $request->user());

        return redirect()->route('dashboard.loyalty.settings')->with('status', __('loyalty.owner.settings_saved'));
    }

    public function qr(Request $request, string $format): Response
    {
        $business = $request->user()->business()->first();
        $qr = $this->loyalty->ensureLoyaltyQr($business);

        return $this->qrDownload($qr->url(), $format, $business->slug.'-loyalty-qr');
    }

    private function prizesTotal(): int
    {
        return (int) Prize::where('is_active', true)->sum('probability_bp');
    }
}
