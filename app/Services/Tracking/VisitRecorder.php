<?php

namespace App\Services\Tracking;

use App\Models\Business;
use App\Models\LinkClick;
use App\Models\NfcCard;
use App\Models\PageLink;
use App\Models\PageVisit;
use App\Models\QrCode;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Records real requests only. Ordinary NFC chips cannot report taps: what we count is the web
 * request a phone makes after opening the card's address. Link-preview robots and browser
 * prefetches are not counted. The raw IP is never stored; hashes are salted per day, so the
 * same visitor cannot be followed from one day to the next.
 */
class VisitRecorder
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp\/|telegram|twitter|linkedin|discord|skype|headless|lighthouse|curl|wget|python|java\/|go-http|okhttp|httpclient|axios|node-fetch|monitor/i';

    public function __construct(private TenantContext $tenant)
    {
    }

    public function shouldCount(Request $request): bool
    {
        $agent = (string) $request->userAgent();
        $purpose = strtolower($request->header('Sec-Purpose', '').$request->header('Purpose', '').$request->header('X-Moz', ''));

        return $agent !== '' && ! preg_match(self::BOTS, $agent) && ! str_contains($purpose, 'prefetch') && ! str_contains($purpose, 'prerender');
    }

    public function visit(Request $request, Business $business, string $source, ?NfcCard $card = null, ?QrCode $qr = null, ?int $chipCounter = null): void
    {
        if ($business->is_demo || ! $this->shouldCount($request)) { // demo businesses never count
            return;
        }

        $this->safely(function () use ($request, $business, $source, $card, $qr, $chipCounter) {
            $now = now();
            $local = $now->copy()->setTimezone($business->timezone ?: config('app.timezone'))->toDateString();

            $visit = new PageVisit;
            $visit->forceFill([
                'business_id' => $business->id, 'source' => $source, 'nfc_card_id' => $card?->id, 'qr_code_id' => $qr?->id,
                'visited_at' => $now, 'local_date' => $local,
                'ip_hash' => $this->hash('ip', $local, (string) $request->ip()),
                'device_hash' => $this->hash('device', $local, $request->ip().'|'.$request->userAgent()),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                'referrer' => $this->referrerHost($request),
                'chip_counter' => $chipCounter,
            ]);
            $this->tenant->forBusiness($business->id, fn () => $visit->save());
        });
    }

    public function click(Request $request, Business $business, PageLink $link): void
    {
        if ($business->is_demo || ! $this->shouldCount($request)) { // demo businesses never count
            return;
        }

        $this->safely(function () use ($business, $link) {
            $now = now();
            $click = new LinkClick;
            $click->forceFill([
                'business_id' => $business->id, 'page_link_id' => $link->id, 'link_type' => $link->type, 'link_url' => $link->url,
                'clicked_at' => $now, 'local_date' => $now->copy()->setTimezone($business->timezone ?: config('app.timezone'))->toDateString(),
            ]);
            $this->tenant->forBusiness($business->id, fn () => $click->save());
        });
    }

    /** A click on a link that is not a page link (e.g. the Google review card). */
    public function clickUrl(Request $request, Business $business, string $type, string $url, ?int $offerId = null): void
    {
        if ($business->is_demo || ! $this->shouldCount($request)) { // demo businesses never count
            return;
        }

        $this->safely(function () use ($business, $type, $url, $offerId) {
            $now = now();
            $click = new LinkClick;
            $click->forceFill([
                'business_id' => $business->id, 'page_link_id' => null, 'offer_id' => $offerId, 'link_type' => $type, 'link_url' => mb_substr($url, 0, 500),
                'clicked_at' => $now, 'local_date' => $now->copy()->setTimezone($business->timezone ?: config('app.timezone'))->toDateString(),
            ]);
            $this->tenant->forBusiness($business->id, fn () => $click->save());
        });
    }

    /** Offers that were really on the visitor's screen (reported once per page view by page.js). */
    public function offersShown(Request $request, Business $business, array $offerIds): void
    {
        if ($business->is_demo || ! $this->shouldCount($request)) {
            return;
        }

        $this->safely(function () use ($business, $offerIds) {
            $local = now($business->timezone ?: config('app.timezone'))->toDateString();
            \Illuminate\Support\Facades\DB::table('offer_impressions')->upsert(
                array_map(fn ($id) => ['business_id' => $business->id, 'offer_id' => $id, 'local_date' => $local, 'shown' => 1], $offerIds),
                ['offer_id', 'local_date'],
                ['shown' => \Illuminate\Support\Facades\DB::raw('shown + 1')],
            );
        });
    }

    /** Counting must never stop a customer from reaching the page. */
    private function safely(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            Log::warning('Visit not recorded: '.$e->getMessage());
        }
    }

    private function hash(string $kind, string $day, string $value): string
    {
        return hash_hmac('sha256', $kind.'|'.$day.'|'.$value, (string) config('app.key'));
    }

    private function referrerHost(Request $request): ?string
    {
        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);

        return $host ? mb_substr($host, 0, 255) : null;
    }
}
