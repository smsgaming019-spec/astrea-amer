<?php

namespace App\Http\Controllers;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\LoyaltyClaim;
use App\Models\LoyaltyCustomer;
use App\Services\Loyalty\LoyaltyService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The customer side of the loyalty card: tap → temporary URL → PIN → today's point → 7th visit game.
 * Uses the session only to bind the tap token and to remember a signed-in customer for 10 minutes.
 * The phone may remember the phone number (encrypted cookie); it never remembers the PIN.
 *
 * "My Loyalty Card" on the website (master brief, Phase 4): phone + PIN also open the card without a tap, and
 * the phone may stay signed in to LOOK at it. That sign-in never gives a point: a point still needs a tap of
 * the loyalty card, the PIN and the cashier. With a signed NTAG 424 tap (owner 2026-12-23) the PIN is needed once
 * per phone, and no cashier.
 */
class LoyaltyController extends Controller
{
    private const CUSTOMER_MINUTES = 10;

    private const CARD_DAYS = 90; // how long a phone may stay signed in to look at the card

    private const CARD_TRIES = 10; // wrong PINs a day, per phone number, when signing in without a tap

    private const DEVICE_COOKIE = 'astrea_dev';

    public function __construct(private TenantContext $tenant, private LoyaltyService $loyalty, private \App\Services\Push\PushService $push)
    {
    }

    public function tap(Request $request, string $token): Response
    {
        $tap = $this->loyalty->claim($token, $request->session()->getId());
        if (! $tap) {
            return $this->notice(null, __('loyalty.public.expired'), 410);
        }
        $business = $this->tenant->asPlatform(fn () => Business::find($tap->business_id));
        $key = $this->key($business);
        $request->session()->put("$key.token", $tap->id);
        $request->session()->forget("$key.customer");

        // Signed NTAG 424 tap on a phone that already entered its PIN once: the point comes without typing
        // anything (owner 2026-12-23). A business that checks the location still shows the PIN screen first.
        $remembered = $tap->signed_tap && ! $this->loyalty->settings($business)->location_check ? $this->cardCustomer($request, $business) : null;
        if ($remembered) {
            return $this->collectAndShow($request, $business, $remembered, $this->device($request, $business))->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
        }

        // A clean address: the token does not stay in the address bar or history.
        return redirect()->route('loyalty.show', $business->slug)->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function show(Request $request, string $slug): Response
    {
        $business = $this->business($slug);
        $key = $this->key($business);
        $this->locale($request, $business);
        $customer = $this->sessionCustomer($request, $business);
        $token = $this->loyalty->liveToken($business, $request->session()->get("$key.token"), $request->session()->getId());

        // Signed in to look at the card. A fresh tap always asks for the PIN again.
        if (! $customer && ! $token) {
            $customer = $this->cardCustomer($request, $business);
        }

        // A purchase waiting for the cashier: show its code until it is confirmed, rejected or expired.
        $claim = $customer ? $this->sessionClaim($request, $business, $customer) : null;
        if ($claim && ! $claim->isLive()) {
            $request->session()->forget("$key.claim");
            session()->now('loyalty_status', ['confirmed' => 'collected', 'rejected' => 'rejected', 'expired' => 'claim_expired'][$claim->state()]);
            $claim = null;
        }

        $state = match (true) {
            $request->session()->has("$key.change_pin") => 'change_pin',
            $claim !== null => 'waiting',
            $customer !== null => 'progress',
            $token !== null => $request->boolean('register') ? 'register' : 'pin',
            default => $request->boolean('register') ? 'register' : 'signin',
        };

        $brand = $this->brand($business);
        $summary = $customer ? $this->tenant->forBusiness($business->id, fn () => $this->loyalty->summary($customer)) : null;
        $cards = app(\App\Services\Loyalty\CardDesignService::class);
        $design = $cards->of($business);

        return response()->view('loyalty.show', $brand + [
            'design' => $design,
            'cardData' => $customer ? $cards->payload($business, $design, $summary['visits'], $customer->name, $brand['logo']) : [],
            'push' => $state === 'progress' && $this->push->available($business),
            'state' => $state,
            'customer' => $customer,
            'summary' => $summary,
            'history' => $customer ? $this->tenant->forBusiness($business->id, fn () => $this->loyalty->history($customer)) : collect(),
            'prizes' => $customer ? $this->loyalty->rewards($business, $customer) : collect(),
            'canWin' => $customer ? $this->loyalty->availablePrizes($business)->where('is_no_prize', false) : collect(),
            'hasTap' => $token !== null,
            'signedTap' => (bool) $token?->signed_tap,
            'claim' => $claim,
            'rememberedPhone' => $this->rememberedPhone($request, $business),
            'expiresIn' => $token ? max(0, (int) floor(now()->diffInSeconds($token->expires_at, false))) : 0,
            'settings' => $this->loyalty->settings($business),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function register(Request $request, string $slug): RedirectResponse
    {
        $business = $this->business($slug);
        $this->locale($request, $business);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'max:24', 'regex:/^\+?[0-9\s\-().]{7,22}$/'],
            'pin' => ['required', 'digits:4', 'confirmed'],
        ]);
        $phone = LoyaltyService::normalizePhone($data['phone']);
        if (! preg_match('/^\+?[0-9]{7,15}$/', $phone)) {
            throw ValidationException::withMessages(['phone' => __('loyalty.public.phone_invalid')]);
        }
        $exists = $this->tenant->forBusiness($business->id, fn () => LoyaltyCustomer::where('phone', $phone)->exists());
        if ($exists) {
            throw ValidationException::withMessages(['phone' => __('loyalty.public.phone_taken')]);
        }

        $device = $this->device($request, $business);
        $customer = $this->loyalty->register($business, $data['name'], $phone, $data['pin'], $device);
        $this->rememberPhone($business, $phone);
        if (! $request->session()->has($this->key($business).'.token')) {
            return $this->openCard($request, $business, $customer, $request->boolean('keep'), 'registered');
        }

        return $this->collectAndShow($request, $business, $customer, $device);
    }

    public function checkIn(Request $request, string $slug): RedirectResponse
    {
        $business = $this->business($slug);
        $this->locale($request, $business);
        $key = $this->key($business);
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:24'],
            'pin' => ['required', 'digits:4'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);
        $phone = ($data['phone'] ?? null) ?: $this->rememberedPhone($request, $business);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('loyalty.public.phone_required')]);
        }

        if (! $this->loyalty->liveToken($business, $request->session()->get("$key.token"), $request->session()->getId())) {
            return redirect()->route('loyalty.show', $business->slug)->with('loyalty_status', 'expired');
        }

        [$customer, $reason] = $this->loyalty->authenticate($business, $phone, $data['pin']);
        if ($reason !== 'ok') {
            $message = match ($reason) {
                'unknown' => __('loyalty.public.unknown_phone'),
                'locked' => __('loyalty.public.locked', ['minutes' => $this->loyalty->settings($business)->pin_lock_minutes]),
                'blocked' => __('loyalty.public.blocked'),
                default => __('loyalty.public.wrong_pin', ['left' => LoyaltyService::MAX_PIN_ATTEMPTS - $customer->failed_pin_attempts]),
            };
            throw ValidationException::withMessages(['pin' => $message]);
        }

        $this->rememberPhone($business, $customer->phone);
        $request->session()->put("$key.geo", isset($data['lat'], $data['lng']) ? ['lat' => (float) $data['lat'], 'lng' => (float) $data['lng'], 'accuracy' => (float) ($data['accuracy'] ?? 0)] : null);

        if ($customer->pin_is_temporary) {
            $request->session()->put("$key.change_pin", $customer->id);

            return redirect()->route('loyalty.show', $business->slug);
        }

        return $this->collectAndShow($request, $business, $customer, $this->device($request, $business));
    }

    /** Open "My Loyalty Card" without a tap: phone + PIN. Shows the card; never gives a point. */
    public function signIn(Request $request, string $slug): RedirectResponse
    {
        $business = $this->business($slug);
        $this->locale($request, $business);
        $data = $request->validate(['phone' => ['nullable', 'string', 'max:24'], 'pin' => ['required', 'digits:4']]);
        $phone = ($data['phone'] ?? null) ?: $this->rememberedPhone($request, $business);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('loyalty.public.phone_required')]);
        }

        // No tap is needed here, so a PIN could be guessed from anywhere: few wrong tries a day per phone number.
        $limit = 'loyalty-card|'.$business->id.'|'.sha1(LoyaltyService::normalizePhone($phone));
        [$customer, $reason] = RateLimiter::tooManyAttempts($limit, self::CARD_TRIES) ? [null, 'locked'] : $this->loyalty->authenticate($business, $phone, $data['pin']);
        if ($reason !== 'ok') {
            RateLimiter::hit($limit, 86400);
            // One answer for every failure: from home, nobody can find out who has a card here.
            throw ValidationException::withMessages(['pin' => __('loyalty.public.signin_failed', ['minutes' => $this->loyalty->settings($business)->pin_lock_minutes])]);
        }
        RateLimiter::clear($limit);
        $this->rememberPhone($business, $customer->phone);
        $request->session()->forget($this->key($business).'.token');
        if ($customer->pin_is_temporary) {
            $request->session()->put($this->key($business).'.change_pin', $customer->id);
            $request->session()->put($this->key($business).'.keep', $request->boolean('keep'));

            return redirect()->route('loyalty.show', $business->slug);
        }

        return $this->openCard($request, $business, $customer, $request->boolean('keep'));
    }

    public function changePin(Request $request, string $slug): RedirectResponse
    {
        $business = $this->business($slug);
        $this->locale($request, $business);
        $key = $this->key($business);
        $id = $request->session()->get("$key.change_pin");
        abort_unless($id, 403);
        $data = $request->validate(['pin' => ['required', 'digits:4', 'confirmed']]);

        $customer = $this->tenant->forBusiness($business->id, fn () => LoyaltyCustomer::findOrFail($id));
        $this->loyalty->changePin($customer, $data['pin']);
        $request->session()->forget("$key.change_pin");
        $keep = (bool) $request->session()->pull("$key.keep", false);
        if (! $request->session()->has("$key.token")) {
            return $this->openCard($request, $business, $customer, $keep);
        }

        return $this->collectAndShow($request, $business, $customer, $this->device($request, $business));
    }

    public function reward(Request $request, string $slug): Response
    {
        $business = $this->business($slug);
        $this->locale($request, $business);
        $customer = $this->sessionCustomer($request, $business) ?? $this->cardCustomer($request, $business);
        if (! $customer) {
            return redirect()->route('loyalty.show', $business->slug);
        }
        $reward = $this->tenant->forBusiness($business->id, fn () => $this->loyalty->pendingReward($customer));
        if (! $reward) {
            return redirect()->route('loyalty.show', $business->slug);
        }

        return response()->view('loyalty.reward', $this->brand($business) + [
            'customer' => $customer,
            'reward' => $reward,
            'games' => $this->loyalty->games($business),
            'prizes' => $this->loyalty->availablePrizes($business),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function play(Request $request, string $slug): JsonResponse|RedirectResponse
    {
        $business = $this->business($slug);
        $this->locale($request, $business);
        $data = $request->validate(['game' => ['required', Rule::in(['wheel', 'scratch'])]]);
        $customer = $this->sessionCustomer($request, $business) ?? $this->cardCustomer($request, $business);
        abort_unless($customer, 403);
        $reward = $this->tenant->forBusiness($business->id, fn () => $this->loyalty->pendingReward($customer));
        abort_unless($reward, 404);

        $result = $this->loyalty->play($business, $reward, $data['game']);
        if ($request->expectsJson()) {
            if ($result['status'] !== 'decided') {
                return response()->json(['status' => $result['status'], 'message' => __('loyalty.public.'.$result['status'])], 409);
            }
            $r = $result['reward'];

            return response()->json([
                'status' => 'decided',
                'prize' => $r->prize->label,
                'prize_id' => $r->prize_id,
                'no_prize' => $r->prize->is_no_prize,
                'code' => $r->code?->code,
            ]);
        }

        return redirect()->route('loyalty.reward', $business->slug)->with('loyalty_status', $result['status']);
    }

    /** Polled by the waiting screen: has the cashier decided yet? Reveals nothing but the state. */
    public function claimState(Request $request, string $slug): JsonResponse
    {
        $business = $this->business($slug);
        $customer = $this->sessionCustomer($request, $business);
        $claim = $customer ? $this->sessionClaim($request, $business, $customer) : null;

        return response()->json(['state' => $claim?->state() ?? 'none'])->header('Cache-Control', 'no-store, private');
    }

    public function forget(Request $request, string $slug): RedirectResponse
    {
        $business = $this->business($slug);
        $request->session()->forget([$this->key($business).'.customer', $this->key($business).'.claim']);
        Cookie::queue(Cookie::forget('astrea_lp_'.$business->id));
        Cookie::queue(Cookie::forget('astrea_card_'.$business->id));

        return redirect()->route('loyalty.show', $business->slug);
    }

    /* ───────────── helpers ───────────── */

    private function collectAndShow(Request $request, Business $business, LoyaltyCustomer $customer, $device): RedirectResponse
    {
        $key = $this->key($business);
        $token = $this->loyalty->liveToken($business, $request->session()->get("$key.token"), $request->session()->getId());
        $status = 'expired';
        if ($token) {
            $result = $this->loyalty->collect($business, $customer, $token, $request->session()->getId(), $device, $request->session()->pull("$key.geo"));
            $status = $result['status'] === 'refused' ? 'refused_'.$result['reason'] : $result['status'];
            if ($token->signed_tap && ! str_starts_with($status, 'refused')) {
                $this->rememberCard($business, $customer); // the next NTAG 424 tap on this phone needs no PIN
            }
            if ($status === 'pending') {
                $request->session()->put("$key.claim", $result['claim']->id);
            }
        }
        $request->session()->forget("$key.token");
        if (! str_starts_with($status, 'refused')) {
            // While a purchase waits for the cashier, the customer stays signed in until it has expired.
            $until = $status === 'pending' ? now()->addMinutes(LoyaltyService::CLAIM_MINUTES + 5) : now()->addMinutes(self::CUSTOMER_MINUTES);
            $request->session()->put("$key.customer", ['id' => $customer->id, 'until' => $until->timestamp]);
        }

        return redirect()->route('loyalty.show', $business->slug)->with('loyalty_status', $status);
    }

    private function business(string $slug): Business
    {
        $business = $this->tenant->asPlatform(fn () => Business::where('slug', $slug)->first());
        abort_if(! $business || $business->status !== BusinessStatus::Active || ! $this->loyalty->enabled($business), 404);

        return $business;
    }

    private function key(Business $business): string
    {
        return 'loyalty.'.$business->id;
    }

    private function sessionCustomer(Request $request, Business $business): ?LoyaltyCustomer
    {
        $s = $request->session()->get($this->key($business).'.customer');
        if (! $s || ($s['until'] ?? 0) < now()->timestamp) {
            return null;
        }

        return $this->tenant->forBusiness($business->id, fn () => LoyaltyCustomer::where('status', 'active')->find($s['id']));
    }

    private function sessionClaim(Request $request, Business $business, LoyaltyCustomer $customer): ?LoyaltyClaim
    {
        $id = $request->session()->get($this->key($business).'.claim');

        return $id ? $this->tenant->forBusiness($business->id, fn () => LoyaltyClaim::where('loyalty_customer_id', $customer->id)->find($id)) : null;
    }

    private function openCard(Request $request, Business $business, LoyaltyCustomer $customer, bool $keep, ?string $status = null): RedirectResponse
    {
        $request->session()->put($this->key($business).'.customer', ['id' => $customer->id, 'until' => now()->addMinutes(self::CUSTOMER_MINUTES)->timestamp]);
        if ($keep) {
            $this->rememberCard($business, $customer);
        }

        return redirect()->route('loyalty.show', $business->slug)->with('loyalty_status', $status);
    }

    private function rememberCard(Business $business, LoyaltyCustomer $customer): void
    {
        Cookie::queue('astrea_card_'.$business->id, $customer->id.'.'.$this->cardStamp($customer), 60 * 24 * self::CARD_DAYS, null, null, null, true, false, 'lax');
    }

    /** The customer this phone stays signed in as (encrypted cookie). A new or reset PIN, or a block, ends it at once. */
    private function cardCustomer(Request $request, Business $business): ?LoyaltyCustomer
    {
        [$id, $stamp] = explode('.', (string) $request->cookie('astrea_card_'.$business->id), 2) + [1 => ''];
        if (! ctype_digit($id)) {
            return null;
        }
        $customer = $this->tenant->forBusiness($business->id, fn () => LoyaltyCustomer::where('status', 'active')->find((int) $id));

        return $customer && ! $customer->pin_is_temporary && hash_equals($this->cardStamp($customer), $stamp) ? $customer : null;
    }

    /** "Yes, send me offers": keeps this phone's address. Only for the customer signed in on this phone. */
    public function pushOn(Request $request, string $slug): \Illuminate\Http\JsonResponse
    {
        $business = $this->business($slug);
        $this->locale($request, $business);
        $customer = $this->sessionCustomer($request, $business) ?? $this->cardCustomer($request, $business);
        abort_unless($customer && $this->push->available($business), 403);
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:1000'], 'keys.p256dh' => ['required', 'string', 'max:100'], 'keys.auth' => ['required', 'string', 'max:40']]);
        $this->push->subscribe($business, $customer, $data['endpoint'], $data['keys']['p256dh'], $data['keys']['auth']);

        return response()->json(['ok' => true]);
    }

    /** Turning offers off needs only the phone's own secret address, so it always works, signed in or not. */
    public function pushOff(Request $request, string $slug): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:1000']]);
        $this->push->unsubscribe($this->business($slug), $data['endpoint']);

        return response()->json(['ok' => true]);
    }

    /** Lets the customer keep the card on the home screen. An iPhone gives notifications only to such an icon. */
    public function manifest(Request $request, string $slug): \Illuminate\Http\JsonResponse
    {
        $business = $this->business($slug);
        $brand = $this->brand($business);
        $icon = $brand['logo'] ? ['src' => route('media.show', $brand['logo']), 'type' => 'image/webp', 'sizes' => 'any'] : ['src' => asset('favicon.png'), 'type' => 'image/png', 'sizes' => 'any'];

        return response()->json([
            'id' => route('loyalty.show', $business->slug, false), 'name' => $business->label, 'short_name' => mb_substr($business->label, 0, 20),
            'start_url' => route('loyalty.show', $business->slug, false), 'scope' => route('loyalty.show', $business->slug, false), 'display' => 'standalone',
            'background_color' => $brand['colors']['background'], 'theme_color' => $brand['colors']['background'], 'icons' => [$icon],
        ], 200, ['Content-Type' => 'application/manifest+json']);
    }

    /** What opens when the customer presses a notification: the offer in the owner's own font and colours. */
    public function message(Request $request, string $slug, string $token): Response
    {
        $business = $this->business($slug);
        $this->locale($request, $business);
        $message = $this->tenant->forBusiness($business->id, function () use ($token) {
            $delivery = \App\Models\PushDelivery::with('message')->where('token', $token)->first();
            if ($delivery && ! $delivery->opened_at) {
                $delivery->forceFill(['opened_at' => now()])->save();
            }

            return $delivery?->message;
        });
        abort_unless($message, 404);

        return response()->view('loyalty.message', $this->brand($business) + ['message' => $message])->header('Cache-Control', 'no-store, private');
    }

    private function cardStamp(LoyaltyCustomer $customer): string
    {
        return substr(hash_hmac('sha256', $customer->id.'|'.$customer->pin_hash, (string) config('app.key')), 0, 32);
    }

    private function device(Request $request, Business $business)
    {
        $id = (string) $request->cookie(self::DEVICE_COOKIE);
        if (! preg_match('/^[A-Za-z0-9]{40}$/', $id)) {
            $id = Str::random(40);
            Cookie::queue(self::DEVICE_COOKIE, $id, 60 * 24 * 730, null, null, null, true, false, 'lax');
        }

        return $this->loyalty->device($business, $id);
    }

    private function rememberedPhone(Request $request, Business $business): ?string
    {
        $p = (string) $request->cookie('astrea_lp_'.$business->id);

        return preg_match('/^\+?[0-9]{7,15}$/', $p) ? $p : null;
    }

    private function rememberPhone(Business $business, string $phone): void
    {
        Cookie::queue('astrea_lp_'.$business->id, $phone, 60 * 24 * 365, null, null, null, true, false, 'lax');
    }

    private function locale(Request $request, Business $business): void
    {
        $lang = $request->query('lang', $request->session()->get('loyalty_lang'));
        if (in_array($lang, ['en', 'ar'], true)) {
            $request->session()->put('loyalty_lang', $lang);
            app()->setLocale($lang);
        } else {
            app()->setLocale(in_array($business->default_locale, ['en', 'ar'], true) ? $business->default_locale : 'en');
        }
    }

    /** The business's own branding from its published page (logo + colours). */
    private function brand(Business $business): array
    {
        return ['business' => $business] + app(\App\Services\PageService::class)->publishedBrand($business);
    }

    private function notice(?Business $business, string $message, int $status): Response
    {
        return response()->view('public.card-notice', ['business' => $business, 'message' => $message], $status)->header('Cache-Control', 'no-store');
    }
}
