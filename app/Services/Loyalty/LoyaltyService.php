<?php

namespace App\Services\Loyalty;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\FraudFlag;
use App\Models\LoyaltyClaim;
use App\Models\LoyaltyCustomer;
use App\Models\LoyaltyReward;
use App\Models\LoyaltySetting;
use App\Models\LoyaltyVisit;
use App\Models\NfcCard;
use App\Models\Prize;
use App\Models\QrCode;
use App\Models\RedemptionCode;
use App\Models\TapToken;
use App\Models\User;
use App\Notifications\LoyaltyAlert;
use App\Services\AuditLogger;
use App\Services\EntitlementService;
use App\Services\Tracking\CodeGenerator;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Bundle One — loyalty (approved security level, CLAUDE.md §8). Layered fraud REDUCTION, not prevention:
 *   1. every tap gets a temporary URL with a random token (only its hash is stored);
 *   2. the token lives token_ttl_seconds (30–60 s) and is redeemed once, atomically;
 *   3. the token is bound to the browser session that first opened it;
 *   4. one point per customer per business per local day (database unique key), given ONLY when a cashier
 *      confirms the purchase (tap + PIN create a pending claim; confirm() gives the point — unified brief part 4).
 *      Exception (owner 2026-12-23): a verified NTAG 424 tap gives the point right after the PIN, without the cashier;
 *   5. 4-digit PIN on every tap, 5 wrong attempts → lock for pin_lock_minutes;
 *   6. optional location (never the only proof); 7. device links and review flags; 8. chip counter as a signal.
 * The tap cannot prove a purchase by itself; the cashier confirmation is what ties a point to a purchase.
 */
class LoyaltyService
{
    public const MAX_PIN_ATTEMPTS = 5;

    public const RAPID_REPEAT_MINUTES = 10;

    /** How long a purchase waits for the cashier before it expires. */
    public const CLAIM_MINUTES = 15;

    public function __construct(
        private TenantContext $tenant,
        private AuditLogger $audit,
        private EntitlementService $entitlements,
        private CodeGenerator $codes,
    ) {
    }

    public function enabled(Business $business): bool
    {
        return $this->entitlements->isEnabled($business, 'loyalty_card');
    }

    public function settings(Business $business): LoyaltySetting
    {
        return $this->tenant->forBusiness($business->id, function () use ($business) {
            $s = LoyaltySetting::find($business->id);
            if (! $s) {
                $s = new LoyaltySetting;
                $s->forceFill(['business_id' => $business->id] + LoyaltySetting::DEFAULTS)->save();
                $s->refresh();
            }

            return $s;
        });
    }

    /* ───────────── Tap → temporary URL ───────────── */

    /**
     * Issue a temporary single-use token for one tap. Returns null when strict mode refuses the tap.
     * $previousCounter is the card's counter BEFORE this tap was recorded. $signed: an NTAG 424 tap whose signature was checked.
     */
    public function issueToken(Request $request, Business $business, ?NfcCard $card, ?QrCode $qr, string $source, ?int $counter, ?int $previousCounter, bool $signed = false): ?string
    {
        $settings = $this->settings($business);
        $signals = [];
        if ($counter !== null && $previousCounter !== null && $counter <= $previousCounter) {
            $signals[] = 'counter_replay';
        }
        if ($source === 'qr') {
            $signals[] = 'qr_scan'; // a printed QR can be photographed and used elsewhere
        }

        if ($settings->strictness === 'strict' && $signals !== []) {
            $this->tenant->forBusiness($business->id, fn () => $this->flag($business, in_array('counter_replay', $signals, true) ? 'counter_replay' : 'qr_scan', null, null, ['source' => $source, 'refused' => true]));

            return null;
        }

        $raw = Str::random(40);
        $this->tenant->forBusiness($business->id, function () use ($business, $card, $qr, $source, $counter, $signals, $raw, $settings, $request, $signed) {
            $t = new TapToken;
            $t->forceFill([
                'business_id' => $business->id,
                'nfc_card_id' => $card?->id,
                'qr_code_id' => $qr?->id,
                'source' => $source,
                'signed_tap' => $signed,
                'token_hash' => self::hash($raw),
                'chip_counter' => $counter,
                'signals' => $signals ?: null,
                'issued_at' => now(),
                'expires_at' => now()->addSeconds(max(30, min(60, (int) $settings->token_ttl_seconds))),
                'ip_hash' => $request->ip() ? AuditLogger::hash($request->ip()) : null,
            ])->save();
        });

        return $raw;
    }

    /** First browser to open the temporary URL owns the token (atomic). */
    public function claim(string $raw, string $sessionId): ?TapToken
    {
        $hash = self::hash($raw);
        $token = $this->tenant->asPlatform(fn () => TapToken::where('token_hash', $hash)->first());
        if (! $token) {
            return null;
        }

        return $this->tenant->forBusiness($token->business_id, function () use ($token, $sessionId) {
            $session = self::hash($sessionId);
            TapToken::whereKey($token->id)->whereNull('session_hash')->whereNull('used_at')->where('expires_at', '>', now())
                ->update(['session_hash' => $session, 'claimed_at' => now()]);
            $fresh = TapToken::find($token->id);

            return $fresh && $fresh->session_hash === $session && $fresh->used_at === null && $fresh->expires_at->isFuture() ? $fresh : null;
        });
    }

    public function liveToken(Business $business, ?int $tokenId, string $sessionId): ?TapToken
    {
        if (! $tokenId) {
            return null;
        }

        return $this->tenant->forBusiness($business->id, fn () => TapToken::whereKey($tokenId)
            ->where('session_hash', self::hash($sessionId))->whereNull('used_at')->where('expires_at', '>', now())->first());
    }

    /* ───────────── Devices ───────────── */

    public function device(Business $business, string $cookieId): Device
    {
        $hash = hash_hmac('sha256', $business->id.'|'.$cookieId, (string) config('app.key'));

        return $this->tenant->forBusiness($business->id, function () use ($business, $hash) {
            $d = Device::where('device_hash', $hash)->first();
            if (! $d) {
                try {
                    $d = new Device;
                    $d->forceFill(['business_id' => $business->id, 'device_hash' => $hash, 'first_seen_at' => now(), 'last_seen_at' => now()])->save();
                } catch (QueryException) {
                    $d = Device::where('device_hash', $hash)->firstOrFail(); // created by a parallel request
                }
            }
            $d->forceFill(['last_seen_at' => now()])->save();

            return $d;
        });
    }

    /* ───────────── Customers ───────────── */

    public static function normalizePhone(string $phone): string
    {
        $p = preg_replace('/[\s\-().]/', '', trim($phone));
        if (str_starts_with($p, '00')) {
            $p = '+'.substr($p, 2);
        }

        return $p;
    }

    public function register(Business $business, string $name, string $phone, string $pin, Device $device): LoyaltyCustomer
    {
        return $this->tenant->forBusiness($business->id, function () use ($business, $name, $phone, $pin, $device) {
            $c = new LoyaltyCustomer;
            $c->forceFill([
                'business_id' => $business->id,
                'name' => $name,
                'phone' => self::normalizePhone($phone),
                'pin_hash' => Hash::make($pin),
                'registered_at' => now(),
            ])->save();
            $this->linkDevice($business, $c, $device);

            return $c;
        });
    }

    /**
     * Check phone + PIN. Returns [customer|null, reason]: ok | unknown | locked | blocked | wrong.
     * Wrong attempts are counted atomically; the 5th locks the account for pin_lock_minutes.
     */
    public function authenticate(Business $business, string $phone, string $pin): array
    {
        $settings = $this->settings($business);

        return $this->tenant->forBusiness($business->id, function () use ($phone, $pin, $settings) {
            return DB::transaction(function () use ($phone, $pin, $settings) {
                $c = LoyaltyCustomer::where('phone', self::normalizePhone($phone))->lockForUpdate()->first();
                if (! $c) {
                    Hash::check($pin, '$2y$12$'.str_repeat('a', 53)); // same timing as a real check

                    return [null, 'unknown'];
                }
                if ($c->status === 'blocked') {
                    return [$c, 'blocked'];
                }
                if ($c->isLocked()) {
                    return [$c, 'locked'];
                }
                if (! Hash::check($pin, $c->pin_hash)) {
                    $attempts = $c->failed_pin_attempts + 1;
                    $lock = $attempts >= self::MAX_PIN_ATTEMPTS;
                    $c->forceFill([
                        'failed_pin_attempts' => $lock ? 0 : $attempts,
                        'locked_until' => $lock ? now()->addMinutes(max(1, (int) $settings->pin_lock_minutes)) : $c->locked_until,
                    ])->save();

                    return [$c, $lock ? 'locked' : 'wrong'];
                }
                if ($c->failed_pin_attempts > 0 || $c->locked_until) {
                    $c->forceFill(['failed_pin_attempts' => 0, 'locked_until' => null])->save();
                }

                return [$c, 'ok'];
            });
        });
    }

    public function changePin(LoyaltyCustomer $customer, string $pin): void
    {
        $this->tenant->forBusiness($customer->business_id, fn () => $customer->forceFill(['pin_hash' => Hash::make($pin), 'pin_is_temporary' => false, 'failed_pin_attempts' => 0, 'locked_until' => null])->save());
    }

    /** Owner/staff reset: a temporary 4-digit PIN, shown once; the customer must choose a new one. Logged. */
    public function resetPin(LoyaltyCustomer $customer, User $actor): string
    {
        $pin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $customer->forceFill(['pin_hash' => Hash::make($pin), 'pin_is_temporary' => true, 'failed_pin_attempts' => 0, 'locked_until' => null])->save();
        $this->audit->log('loyalty.pin_reset', $customer, after: ['temporary' => true], actor: $actor);

        return $pin;
    }

    public function setBlocked(LoyaltyCustomer $customer, bool $blocked, User $actor): void
    {
        $before = $customer->status;
        $customer->forceFill(['status' => $blocked ? 'blocked' : 'active'])->save();
        $this->audit->log($blocked ? 'loyalty.customer_blocked' : 'loyalty.customer_unblocked', $customer, ['status' => $before], ['status' => $customer->status], $actor);
    }

    /* ───────────── The point ───────────── */

    /**
     * A verified tap + PIN asks for today's point. Returns ['status' => pending|collected|already|expired|refused, ...].
     * Token redeemed once in one transaction. Ordinary cards and QR codes wait for confirm() (cashier); a signed
     * NTAG 424 tap gets its point here.
     */
    public function collect(Business $business, LoyaltyCustomer $customer, TapToken $token, string $sessionId, Device $device, ?array $geo): array
    {
        $settings = $this->settings($business);

        return $this->tenant->forBusiness($business->id, function () use ($business, $customer, $token, $sessionId, $device, $geo, $settings) {
            return DB::transaction(function () use ($business, $customer, $token, $sessionId, $device, $geo, $settings) {
                $used = TapToken::whereKey($token->id)->where('session_hash', self::hash($sessionId))
                    ->whereNull('used_at')->where('expires_at', '>', now())
                    ->update(['used_at' => now(), 'device_id' => $device->id]);
                if ($used !== 1) {
                    return ['status' => 'expired'];
                }

                $customer = LoyaltyCustomer::whereKey($customer->id)->lockForUpdate()->first();
                $this->linkDevice($business, $customer, $device);
                $signals = $token->signals ?? [];

                // Location: optional, never the only proof. Strict mode refuses a point outside the area.
                if ($settings->location_check && $settings->latitude !== null && $settings->longitude !== null) {
                    $distance = $geo ? self::distance($settings->latitude, $settings->longitude, $geo['lat'], $geo['lng']) : null;
                    if ($distance === null || $distance > $settings->radius_m + min(500, (int) ($geo['accuracy'] ?? 0))) {
                        $signals[] = 'location_mismatch';
                        $this->flag($business, 'location_mismatch', $customer, $device, ['distance_m' => $distance === null ? null : (int) $distance]);
                        if ($settings->strictness === 'strict') {
                            return ['status' => 'refused', 'reason' => 'location'];
                        }
                    }
                }

                // Several accounts on one phone.
                $accounts = DB::table('loyalty_customer_devices')->where('device_id', $device->id)->count();
                if ($accounts > max(1, (int) $settings->max_accounts_per_device)) {
                    $signals[] = 'multi_account_device';
                    $this->flag($business, 'multi_account_device', $customer, $device, ['accounts' => $accounts]);
                    if ($settings->strictness !== 'relaxed') {
                        return ['status' => 'refused', 'reason' => 'device'];
                    }
                }
                if (in_array('counter_replay', $signals, true)) {
                    $this->flag($business, 'counter_replay', $customer, $device, ['chip_counter' => $token->chip_counter]);
                }

                $local = now()->setTimezone($business->timezone);
                $today = LoyaltyVisit::where('loyalty_customer_id', $customer->id)->whereDate('local_date', $local->toDateString())->first();
                if ($today) {
                    if ($today->visited_at->gt(now()->subMinutes(self::RAPID_REPEAT_MINUTES))) {
                        $this->flag($business, 'rapid_repeat', $customer, $device, ['first' => $today->visited_at->toIso8601String()]);
                    }

                    return ['status' => 'already'] + $this->summary($customer);
                }

                // The point is given only when the cashier confirms the purchase. One live claim per customer:
                // a new tap refreshes it (same code) instead of creating a second one.
                $claim = LoyaltyClaim::where('loyalty_customer_id', $customer->id)->where('status', 'pending')->where('expires_at', '>', now())->lockForUpdate()->first();
                if (! $claim) {
                    $claim = new LoyaltyClaim;
                    $claim->forceFill([
                        'business_id' => $business->id,
                        'loyalty_customer_id' => $customer->id,
                        'code' => str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT),
                        'status' => 'pending',
                        'requested_at' => now(),
                    ]);
                }
                $claim->forceFill([
                    'tap_token_id' => $token->id,
                    'device_id' => $device->id,
                    'signals' => $signals ?: null,
                    'latitude' => $geo['lat'] ?? null,
                    'longitude' => $geo['lng'] ?? null,
                    'accuracy_m' => isset($geo['accuracy']) ? (int) $geo['accuracy'] : null,
                    'expires_at' => now()->addMinutes(self::CLAIM_MINUTES),
                ])->save();

                if ($token->signed_tap) {
                    $result = $this->award($business, $claim, null);
                    if (in_array($result['status'], ['confirmed', 'already'], true)) {
                        return ['status' => $result['status'] === 'confirmed' ? 'collected' : 'already'] + $result;
                    }
                }

                return ['status' => 'pending', 'claim' => $claim] + $this->summary($customer);
            });
        });
    }

    /**
     * Cashier confirms a purchase. One transaction, claim and customer rows
     * locked, unique (customer, local day) in the database — two cashiers pressing at once give one point.
     * Returns ['status' => confirmed|already|expired|decided|blocked|demo, ...].
     */
    public function confirm(Business $business, LoyaltyClaim $claim, User $actor): array
    {
        return $this->award($business, $claim, $actor);
    }

    /** Gives the point for a pending claim. $actor is the cashier, or null for a signed NTAG 424 tap. */
    private function award(Business $business, LoyaltyClaim $claim, ?User $actor): array
    {
        if ($business->is_demo) {
            return ['status' => 'demo']; // a demo never gives a real point
        }

        return $this->tenant->forBusiness($business->id, function () use ($business, $claim, $actor) {
            $result = DB::transaction(function () use ($business, $claim, $actor) {
                $claim = LoyaltyClaim::whereKey($claim->id)->lockForUpdate()->firstOrFail();
                if ($claim->status !== 'pending') {
                    return ['status' => 'decided', 'claim' => $claim];
                }
                if (! $claim->expires_at->isFuture()) {
                    $claim->forceFill(['status' => 'expired'])->save();

                    return ['status' => 'expired', 'claim' => $claim];
                }
                $customer = LoyaltyCustomer::whereKey($claim->loyalty_customer_id)->lockForUpdate()->firstOrFail();
                if ($customer->status !== 'active') {
                    return ['status' => 'blocked', 'claim' => $claim];
                }

                $local = now()->setTimezone($business->timezone);
                $close = fn (string $status) => $claim->forceFill(['status' => $status, 'decided_by' => $actor?->id, 'decided_at' => now()])->save();
                if (LoyaltyVisit::where('loyalty_customer_id', $customer->id)->whereDate('local_date', $local->toDateString())->exists()) {
                    $close('rejected');

                    return ['status' => 'already', 'claim' => $claim, 'customer' => $customer] + $this->summary($customer);
                }

                [$cycle, $n] = $customer->progress();
                if ($n >= LoyaltyCustomer::VISITS_PER_REWARD) {
                    $cycle++; // A2: the counter restarts after the reward
                    $n = 0;
                }

                try {
                    $visit = new LoyaltyVisit;
                    $visit->forceFill([
                        'business_id' => $business->id,
                        'loyalty_customer_id' => $customer->id,
                        'tap_token_id' => $claim->tap_token_id,
                        'loyalty_claim_id' => $claim->id,
                        'confirmed_by' => $actor?->id,
                        'local_date' => $local->toDateString(),
                        'visited_at' => now(),
                        'cycle_no' => $cycle,
                        'visit_no' => $n + 1,
                        'latitude' => $claim->latitude,
                        'longitude' => $claim->longitude,
                        'accuracy_m' => $claim->accuracy_m,
                        'device_id' => $claim->device_id,
                        'signals' => $claim->signals,
                    ])->save();
                } catch (QueryException $e) {
                    if (($e->errorInfo[1] ?? null) === 1062) {
                        return ['status' => 'already', 'claim' => $claim, 'customer' => $customer] + $this->summary($customer);
                    }
                    throw $e;
                }

                $close('confirmed');
                $customer->forceFill(['last_visit_at' => now()])->save();

                // Exactly one game credit per seven points (unique customer + cycle in the database).
                if ($visit->visit_no === LoyaltyCustomer::VISITS_PER_REWARD) {
                    $reward = new LoyaltyReward;
                    $reward->forceFill(['business_id' => $business->id, 'loyalty_customer_id' => $customer->id, 'cycle_no' => $cycle, 'earned_at' => now(), 'status' => 'awaiting_choice'])->save();
                    if ($this->availablePrizes($business)->isEmpty()) {
                        $this->alertOwners($business, 'no_prizes');
                    }
                }

                return ['status' => 'confirmed', 'claim' => $claim, 'customer' => $customer, 'visit' => $visit] + $this->summary($customer);
            });
            if ($result['status'] === 'confirmed') {
                $this->audit->log($actor ? 'loyalty.purchase_confirmed' : 'loyalty.point_by_signed_tap', $result['claim'], after: ['customer_id' => $result['customer']->id, 'point' => $result['visit']->visit_no, 'cycle' => $result['visit']->cycle_no], actor: $actor, businessId: $business->id);
            }

            return $result;
        });
    }

    /** Cashier refuses a claim (no purchase). Logged. */
    public function reject(Business $business, LoyaltyClaim $claim, User $actor): bool
    {
        return $this->tenant->forBusiness($business->id, function () use ($business, $claim, $actor) {
            $n = LoyaltyClaim::whereKey($claim->id)->where('status', 'pending')->update(['status' => 'rejected', 'decided_by' => $actor->id, 'decided_at' => now()]);
            if ($n === 1) {
                $this->audit->log('loyalty.purchase_rejected', $claim, after: ['customer_id' => $claim->loyalty_customer_id], actor: $actor, businessId: $business->id);
            }

            return $n === 1;
        });
    }

    /** Claims the cashier can act on now, oldest first. */
    public function pendingClaims(Business $business)
    {
        return $this->tenant->forBusiness($business->id, fn () => LoyaltyClaim::with('customer')->where('status', 'pending')->where('expires_at', '>', now())->orderBy('requested_at')->limit(50)->get());
    }

    /** The customer's own points, newest first (for the customer screen and the cashier check). */
    public function history(LoyaltyCustomer $customer, int $limit = 10)
    {
        return LoyaltyVisit::with('confirmer:id,name', 'tapToken:id,signed_tap')->where('loyalty_customer_id', $customer->id)->orderByDesc('visited_at')->orderByDesc('id')->limit($limit)->get();
    }

    /** The customer's prizes, newest first, with what happened to each one. */
    public function rewards(Business $business, LoyaltyCustomer $customer, int $limit = 10)
    {
        return $this->tenant->forBusiness($business->id, fn () => LoyaltyReward::with('prize', 'code')->where('loyalty_customer_id', $customer->id)->orderByDesc('id')->limit($limit)->get());
    }

    public function summary(LoyaltyCustomer $customer): array
    {
        [$cycle, $n] = $customer->progress();

        return ['cycle' => $cycle, 'visits' => $n, 'reward' => $this->pendingReward($customer)];
    }

    public function pendingReward(LoyaltyCustomer $customer): ?LoyaltyReward
    {
        return LoyaltyReward::with('prize', 'code')->where('loyalty_customer_id', $customer->id)
            ->where(fn ($q) => $q->where('status', 'awaiting_choice')->orWhere(fn ($q) => $q->where('status', 'awarded')->whereHas('code', fn ($c) => $c->where('status', 'issued'))))
            ->orderBy('id')->first();
    }

    /* ───────────── Prizes and the game ───────────── */

    /** Games the customer may choose: only those whose feature is unlocked for this business. */
    public function games(Business $business): array
    {
        return array_values(array_filter(array_keys(LoyaltyReward::GAMES), fn ($g) => $this->entitlements->isEnabled($business, LoyaltyReward::GAMES[$g])));
    }

    public function availablePrizes(Business $business)
    {
        return $this->tenant->forBusiness($business->id, fn () => Prize::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('stock_remaining')->orWhere('stock_remaining', '>', 0))
            ->orderBy('sort')->orderBy('id')->get());
    }

    /**
     * Decide the prize on the server (the animation only shows it). Replays return the same result.
     * Out-of-stock prizes are skipped; the remaining ones keep their relative chances.
     */
    public function play(Business $business, LoyaltyReward $reward, string $game): array
    {
        return $this->tenant->forBusiness($business->id, function () use ($business, $reward, $game) {
            return DB::transaction(function () use ($business, $reward, $game) {
                $reward = LoyaltyReward::whereKey($reward->id)->lockForUpdate()->firstOrFail();
                if ($reward->status !== 'awaiting_choice') {
                    return ['status' => 'decided', 'reward' => $reward->load('prize', 'code')];
                }
                if (! in_array($game, $this->games($business), true)) {
                    return ['status' => 'game_unavailable'];
                }

                $prizes = Prize::where('is_active', true)->where(fn ($q) => $q->whereNull('stock_remaining')->orWhere('stock_remaining', '>', 0))
                    ->orderBy('sort')->orderBy('id')->lockForUpdate()->get();
                $total = (int) $prizes->sum('probability_bp');
                if ($prizes->isEmpty() || $total <= 0) {
                    $this->alertOwners($business, 'no_prizes');

                    return ['status' => 'no_prizes'];
                }

                $roll = random_int(1, $total);
                $prize = $prizes->first(function (Prize $p) use (&$roll) {
                    $roll -= $p->probability_bp;

                    return $roll <= 0;
                });

                if ($prize->stock_remaining !== null) {
                    $prize->forceFill(['stock_remaining' => $prize->stock_remaining - 1])->save();
                    if ($prize->stock_remaining === 0) {
                        $this->alertOwners($business, $this->availablePrizes($business)->isEmpty() ? 'no_prizes' : 'prize_out', $prize);
                    }
                }

                $reward->forceFill(['game' => $game, 'prize_id' => $prize->id, 'decided_at' => now(), 'status' => 'awarded'])->save();
                if (! $prize->is_no_prize) {
                    $code = new RedemptionCode;
                    $code->forceFill(['business_id' => $business->id, 'loyalty_reward_id' => $reward->id, 'code' => $this->redemptionCode(), 'status' => 'issued'])->save();
                } else {
                    $reward->forceFill(['status' => 'redeemed'])->save();
                }
                $this->audit->log('loyalty.reward_decided', $reward, after: ['game' => $game, 'prize_id' => $prize->id], actor: null, businessId: $business->id);

                return ['status' => 'decided', 'reward' => $reward->load('prize', 'code'), 'prizes' => $prizes];
            });
        });
    }

    /** Single-use: only one request can move a code from issued to redeemed. */
    public function redeem(string $code, User $actor): array
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
        $row = RedemptionCode::with('reward.prize', 'reward.customer')->where('code', $code)->first();
        if (! $row) {
            return ['status' => 'unknown', 'code' => null];
        }

        $done = DB::transaction(function () use ($row, $actor) {
            $n = RedemptionCode::whereKey($row->id)->where('status', 'issued')->update(['status' => 'redeemed', 'redeemed_at' => now(), 'redeemed_by' => $actor->id]);
            if ($n === 1) {
                LoyaltyReward::whereKey($row->loyalty_reward_id)->update(['status' => 'redeemed']);
            }

            return $n === 1;
        });

        $row->refresh();
        if ($done) {
            $this->audit->log('loyalty.code_redeemed', $row, after: ['code' => $row->code], actor: $actor);
        }

        return ['status' => $done ? 'redeemed' : ($row->status === 'redeemed' ? 'already' : 'void'), 'code' => $row];
    }

    /** Replace the prize list; active prizes must total exactly 100%. Logged with before/after. */
    public function savePrizes(Business $business, array $rows, User $actor): void
    {
        DB::transaction(function () use ($business, $rows, $actor) {
            $existing = Prize::orderBy('sort')->lockForUpdate()->get()->keyBy('id');
            $before = $existing->map(fn (Prize $p) => $p->only(['name_en', 'name_ar', 'probability_bp', 'stock_total', 'stock_remaining', 'is_no_prize', 'is_active']))->values()->all();
            $kept = [];
            foreach (array_values($rows) as $i => $row) {
                $prize = ! empty($row['id']) && $existing->has($row['id']) ? $existing[$row['id']] : new Prize;
                $stock = $row['stock'] ?? null;
                $stockTotal = $stock === null || $stock === '' ? null : (int) $stock;
                if (! $prize->exists) {
                    $remaining = $stockTotal;
                } elseif ($stockTotal === null) {
                    $remaining = null;
                } else {
                    // Changing the stock keeps what was already given away.
                    $given = $prize->stock_total !== null ? max(0, $prize->stock_total - (int) $prize->stock_remaining) : 0;
                    $remaining = max(0, $stockTotal - $given);
                }
                $prize->forceFill([
                    'business_id' => $business->id,
                    'name_en' => ($row['name_en'] ?? null) ?: null,
                    'name_ar' => ($row['name_ar'] ?? null) ?: null,
                    'probability_bp' => (int) round(((float) $row['probability']) * 100),
                    'stock_total' => $stockTotal,
                    'stock_remaining' => $remaining,
                    'is_no_prize' => (bool) ($row['is_no_prize'] ?? false),
                    'is_active' => (bool) ($row['is_active'] ?? false),
                    'sort' => $i,
                ])->save();
                $kept[] = $prize->id;
            }
            // Prizes already won keep their history: removed rows are switched off, not deleted.
            Prize::whereNotIn('id', $kept)->update(['is_active' => false, 'probability_bp' => 0]);
            $after = Prize::orderBy('sort')->get()->map(fn (Prize $p) => $p->only(['name_en', 'name_ar', 'probability_bp', 'stock_total', 'stock_remaining', 'is_no_prize', 'is_active']))->values()->all();
            $this->audit->log('loyalty.prizes_updated', null, ['prizes' => $before], ['prizes' => $after], $actor, $business->id);
        });
    }

    public function saveSettings(LoyaltySetting $settings, array $data, User $actor): void
    {
        $before = $settings->only(array_keys($data));
        $settings->forceFill($data)->save();
        $this->audit->log('loyalty.settings_updated', $settings, $before, $settings->only(array_keys($data)), $actor);
    }

    public function ensureLoyaltyQr(Business $business): QrCode
    {
        return $this->tenant->asPlatform(fn () => DB::transaction(function () use ($business) {
            Business::whereKey($business->id)->lockForUpdate()->first();
            $qr = QrCode::where('business_id', $business->id)->where('purpose', 'loyalty')->whereNull('label')->orderBy('id')->first();
            if ($qr) {
                return $qr;
            }
            $qr = new QrCode;
            $qr->forceFill(['code' => $this->codes->unique(), 'business_id' => $business->id, 'purpose' => 'loyalty', 'status' => 'active'])->save();
            $this->audit->log('qr.created', $qr, after: ['code' => $qr->code, 'loyalty' => true], actor: null, businessId: $business->id);

            return $qr;
        }));
    }

    /* ───────────── helpers ───────────── */

    public function flag(Business $business, string $type, ?LoyaltyCustomer $customer, ?Device $device, array $details = []): void
    {
        $f = new FraudFlag;
        $f->forceFill(['business_id' => $business->id, 'loyalty_customer_id' => $customer?->id, 'device_id' => $device?->id, 'type' => $type, 'details' => $details ?: null, 'status' => 'open'])->save();
    }

    private function linkDevice(Business $business, LoyaltyCustomer $customer, Device $device): void
    {
        DB::table('loyalty_customer_devices')->insertOrIgnore(['loyalty_customer_id' => $customer->id, 'device_id' => $device->id, 'first_seen_at' => now()]);
    }

    private function alertOwners(Business $business, string $kind, ?Prize $prize = null): void
    {
        $owners = $this->tenant->asPlatform(fn () => User::where('business_id', $business->id)->where('role', Role::Owner)->get());
        foreach ($owners as $owner) {
            $owner->notify(new LoyaltyAlert($business->id, $kind, $prize?->name_en ?: $prize?->name_ar));
        }
    }

    private function redemptionCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= CodeGenerator::ALPHABET[random_int(0, strlen(CodeGenerator::ALPHABET) - 1)];
            }
            $code = strtoupper($code);
        } while (RedemptionCode::withoutGlobalScopes()->where('code', $code)->exists());

        return $code;
    }

    public static function hash(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }

    /** Great-circle distance in metres. */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }
}
