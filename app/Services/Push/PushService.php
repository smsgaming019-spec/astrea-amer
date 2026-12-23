<?php

namespace App\Services\Push;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\LoyaltyCustomer;
use App\Models\PushDelivery;
use App\Models\PushMessage;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EntitlementService;
use App\Services\MediaService;
use App\Support\Tenancy\TenantContext;
use Composer\CaBundle\CaBundle;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Notifications from a business to its loyalty customers (owner request 2026-12-23). Only phones whose owner pressed
 * "Yes" and allowed notifications get them; a name and phone number alone can never receive one.
 */
class PushService
{
    /** A business cannot flood its customers. */
    public const PER_DAY = 3;

    /** If the server was off at the chosen time, a message older than this is not sent: "at 2 pm" means at 2 pm. */
    private const LATE_MINUTES = 60;

    private const CHUNK = 50;

    public function __construct(private TenantContext $tenant, private AuditLogger $audit, private MediaService $media, private EntitlementService $entitlements)
    {
    }

    public function available(Business $business): bool
    {
        return WebPush::configured() && $this->entitlements->isEnabled($business, 'loyalty_card');
    }

    public function subscribe(Business $business, LoyaltyCustomer $customer, string $endpoint, string $publicKey, string $auth): void
    {
        if (! WebPush::allowed($endpoint) || ! WebPush::validKeys($publicKey, $auth)) {
            throw ValidationException::withMessages(['endpoint' => __('push.customer.failed')]);
        }
        $hash = hash('sha256', $endpoint);
        $this->tenant->forBusiness($business->id, function () use ($business, $customer, $endpoint, $publicKey, $auth, $hash) {
            $sub = PushSubscription::where('endpoint_hash', $hash)->first() ?? new PushSubscription;
            $sub->forceFill(['business_id' => $business->id, 'loyalty_customer_id' => $customer->id, 'endpoint' => $endpoint, 'endpoint_hash' => $hash, 'public_key' => $publicKey, 'auth_secret' => $auth])->save();
        });
    }

    public function unsubscribe(Business $business, string $endpoint): void
    {
        $this->tenant->forBusiness($business->id, fn () => PushSubscription::where('endpoint_hash', hash('sha256', $endpoint))->delete());
    }

    /** @param array{title: string, body: string, look: array, audience: string} $data $sendAt null = now */
    public function schedule(Business $business, array $data, ?Carbon $sendAt, ?UploadedFile $image, User $actor): PushMessage
    {
        $sendAt ??= now();
        $day = $sendAt->copy()->setTimezone($business->timezone);
        $image = $image ? $this->media->store($business, $image, 'other', $actor)->uuid : null;

        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $data, $sendAt, $day, $image, $actor) {
            Business::whereKey($business->id)->lockForUpdate()->first();
            $sameDay = PushMessage::whereNotIn('status', ['cancelled', 'missed'])->whereBetween('send_at', [$day->copy()->startOfDay()->utc(), $day->copy()->endOfDay()->utc()])->count();
            if ($sameDay >= self::PER_DAY) {
                throw ValidationException::withMessages(['date' => __('push.owner.too_many', ['n' => self::PER_DAY])]);
            }
            $message = new PushMessage;
            $message->forceFill(['business_id' => $business->id, 'created_by' => $actor->id, 'image' => $image, 'send_at' => $sendAt, 'status' => 'scheduled'] + $data)->save();
            $this->audit->log('push.scheduled', $message, after: ['title' => $message->title, 'send_at' => $sendAt->toIso8601String(), 'audience' => $message->audience], actor: $actor, businessId: $business->id);

            return $message;
        }));
    }

    public function cancel(PushMessage $message, User $actor): bool
    {
        $done = PushMessage::whereKey($message->id)->where('status', 'scheduled')->update(['status' => 'cancelled']) === 1;
        if ($done) {
            $this->audit->log('push.cancelled', $message, actor: $actor, businessId: $message->business_id);
        }

        return $done;
    }

    /** Phones that would get a message for this audience now. @return Collection<int, PushSubscription> */
    public function targets(string $audience): Collection
    {
        $subs = PushSubscription::whereHas('customer', fn ($q) => $q->where('status', 'active'))
            ->with(['customer' => fn ($q) => $q->withCount('visits')])->get();

        return match ($audience) {
            'regular' => $subs->filter(fn ($s) => $s->customer->visits_count >= 2),
            'near' => $subs->filter(fn ($s) => in_array($s->customer->progress()[1], [5, 6], true)),
            default => $subs,
        };
    }

    /** Sends everything whose time has come. Called every minute by the scheduler. @return int messages sent */
    public function sendDue(): int
    {
        if (! WebPush::configured()) {
            return 0;
        }
        $due = $this->tenant->asPlatform(fn () => PushMessage::where(fn ($q) => $q->where('status', 'scheduled')->where('send_at', '<=', now()))
            // A run that stopped half-way is continued; phones already done are not sent to again.
            ->orWhere(fn ($q) => $q->where('status', 'sending')->where('updated_at', '<', now()->subMinutes(10)))
            ->orderBy('send_at')->limit(100)->get());
        $sent = 0;
        foreach ($due as $message) {
            $business = $this->tenant->asPlatform(fn () => Business::find($message->business_id));
            $sent += (int) $this->tenant->forBusiness($business->id, fn () => $this->send($business, $message));
        }

        return $sent;
    }

    private function send(Business $business, PushMessage $message): bool
    {
        $claimed = PushMessage::whereKey($message->id)->where('status', $message->status)->where('updated_at', $message->updated_at)
            ->update(['status' => 'sending', 'updated_at' => now()->addSecond()]);
        if (! $claimed) {
            return false; // another run has it
        }
        $late = $message->status === 'scheduled' && $message->send_at->lt(now()->subMinutes(self::LATE_MINUTES));
        if ($late || $business->status !== BusinessStatus::Active || ! $this->available($business)) {
            PushMessage::whereKey($message->id)->update(['status' => 'missed']);
            $this->audit->log('push.missed', $message, after: ['late' => $late], businessId: $business->id);

            return false;
        }

        foreach ($this->targets($message->audience)->chunk(500) as $subs) {
            PushDelivery::insertOrIgnore($subs->map(fn ($s) => ['business_id' => $business->id, 'push_message_id' => $message->id, 'push_subscription_id' => $s->id, 'token' => Str::random(32), 'status' => 'pending', 'created_at' => now()])->values()->all());
        }
        $brand = app(\App\Services\PageService::class)->publishedBrand($business);
        PushDelivery::where('push_message_id', $message->id)->where('status', 'pending')->with('subscription')
            ->chunkById(self::CHUNK, function ($deliveries) use ($business, $message, $brand) {
                $this->post($business, $message, $deliveries->filter(fn ($d) => $d->subscription), $brand['logo']);
                PushMessage::whereKey($message->id)->update(['updated_at' => now()]);
            });
        PushMessage::whereKey($message->id)->update(['status' => 'sent', 'sent_at' => now()]);
        $this->audit->log('push.sent', $message, after: ['phones' => PushDelivery::where('push_message_id', $message->id)->where('status', 'sent')->count()], businessId: $business->id);

        return true;
    }

    /** @param Collection<int, PushDelivery> $deliveries */
    private function post(Business $business, PushMessage $message, Collection $deliveries, ?string $logo): void
    {
        $answers = Http::pool(fn ($pool) => $deliveries->map(fn ($d) => $pool->as((string) $d->id)->timeout(15)->withOptions(['allow_redirects' => false, 'verify' => CaBundle::getSystemCaRootBundlePath()])
            ->withHeaders(WebPush::headers($d->subscription->endpoint))
            ->withBody(WebPush::encrypt($this->payload($business, $message, $d, $logo), $d->subscription->public_key, $d->subscription->auth_secret), 'application/octet-stream')
            ->post($d->subscription->endpoint))->all());
        foreach ($deliveries as $d) {
            $r = $answers[(string) $d->id] ?? null;
            $code = $r instanceof Response ? $r->status() : 0;
            $status = match (true) { $code >= 200 && $code < 300 => 'sent', in_array($code, [404, 410], true) => 'gone', default => 'failed' };
            PushDelivery::whereKey($d->id)->update(['status' => $status]);
            if ($status === 'failed') {
                Log::warning('Notification not accepted', ['delivery' => $d->id, 'code' => $code, 'reason' => $r instanceof \Throwable ? $r::class : null]);
            }
            if ($status === 'gone') {
                $d->subscription->delete(); // the phone turned notifications off or no longer exists
            }
        }
    }

    private function payload(Business $business, PushMessage $message, PushDelivery $d, ?string $logo): string
    {
        return (string) json_encode([
            'title' => $message->title, 'body' => $message->body,
            'icon' => $logo ? route('media.show', $logo) : null,
            'image' => $message->image ? route('media.show', $message->image) : null,
            'url' => route('loyalty.message', [$business->slug, $d->token]),
            'dir' => preg_match('/\p{Arabic}/u', $message->title.$message->body) ? 'rtl' : 'ltr', 'tag' => 'm'.$message->id,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
