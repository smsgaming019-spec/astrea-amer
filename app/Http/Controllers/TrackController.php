<?php

namespace App\Http\Controllers;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\NfcCard;
use App\Models\Ntag424Link;
use App\Models\Page;
use App\Models\PageLink;
use App\Models\QrCode;
use App\Services\Loyalty\LoyaltyService;
use App\Services\Loyalty\Ntag424Verifier;
use App\Services\Tracking\VisitRecorder;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Managed redirect addresses printed on cards and QR codes:
 *   /t/{uid}  NFC tap of a card        /q/{code} QR scan (stand-alone code, or the QR printed on a card)
 *   /n/{code} NTAG 424 DNA loyalty tap (signed, works once)
 *   /l/{link} click on a page link
 * Always 302 + no-store: browsers must ask us every time, so destinations can change without reprogramming.
 */
class TrackController extends Controller
{
    public function __construct(private TenantContext $tenant, private VisitRecorder $recorder, private LoyaltyService $loyalty, private Ntag424Verifier $ntag424)
    {
    }

    public function nfc(Request $request, string $uid): Response
    {
        $card = $this->tenant->asPlatform(fn () => NfcCard::with('business')->where('uid', strtolower($uid))->first());
        $counter = $this->chipCounter($request);
        $previous = $card?->last_chip_counter; // before this tap: lets the loyalty check spot a replayed counter

        if ($card && $card->status === 'active' && $counter !== null) {
            // NTAG counter mirror: a signal only (not signed).
            $this->tenant->asPlatform(fn () => NfcCard::whereKey($card->id)
                ->where(fn ($q) => $q->whereNull('last_chip_counter')->orWhere('last_chip_counter', '<', $counter))
                ->update(['last_chip_counter' => $counter]));
        }

        return $this->resolve($request, $card, null, 'nfc', $counter, $previous);
    }

    /**
     * NTAG 424 DNA loyalty card. The address is accepted once: its signature must be right and its tap counter
     * newer than every earlier tap of that chip. A copied, shared or already used address opens nothing.
     */
    public function ntag424(Request $request, string $code): Response
    {
        $link = $this->tenant->asPlatform(fn () => Ntag424Link::where('code', strtolower($code))->first());
        $business = $link ? $this->tenant->asPlatform(fn () => Business::find($link->business_id)) : null;
        if (! $business || $business->status !== BusinessStatus::Active) {
            return $this->inactive();
        }
        app()->setLocale(in_array($business->default_locale, ['en', 'ar'], true) ? $business->default_locale : 'en');

        [$d, $m] = [$request->query('d'), $request->query('m')];
        $tap = is_string($d) && is_string($m) ? $this->ntag424->read($link, $d, $m) : null;
        if (! $tap) {
            return $this->tapNotice($business, 'ntag_invalid');
        }
        // A link preview or a browser loading ahead must not use up the customer's tap.
        if (! $request->isMethod('GET') || ! $this->recorder->shouldCount($request)) {
            return response()->noContent()->header('Cache-Control', 'no-store');
        }
        if (! $this->ntag424->consume($business, $tap[0], $tap[1])) {
            return $this->tapNotice($business, 'ntag_used');
        }

        return $this->loyaltyTap($request, $business, null, null, 'nfc', $tap[1], null, true);
    }

    private function tapNotice(Business $business, string $message): Response
    {
        return response()->view('public.card-notice', ['business' => $business, 'message' => __('loyalty.public.'.$message)], 403)
            ->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function qr(Request $request, string $code): Response
    {
        $code = strtolower($code);
        $qr = $this->tenant->asPlatform(fn () => QrCode::with('business')->where('code', $code)->first());
        if ($qr) {
            if ($qr->status !== 'active') {
                return $this->inactive();
            }
            if ($qr->purpose === 'loyalty') {
                return $this->loyaltyTap($request, $qr->business, null, $qr, 'qr', null, null);
            }

            return $this->go($request, $qr->business, $qr->destination_url, 'qr', null, $qr, null, $qr->purpose);
        }

        // The QR printed on an ASTREA card carries the card's ID.
        $card = $this->tenant->asPlatform(fn () => NfcCard::with('business')->where('uid', $code)->first());

        return $this->resolve($request, $card, null, 'qr', null);
    }

    public function link(Request $request, int $link): RedirectResponse
    {
        [$pageLink, $business] = $this->tenant->asPlatform(function () use ($link) {
            $pageLink = PageLink::find($link);
            $page = $pageLink ? Page::where('published_version_id', $pageLink->page_version_id)->first() : null;

            return [$pageLink, $page ? Business::find($page->business_id) : null];
        });
        abort_if(! $pageLink || ! $business || ! $pageLink->is_visible || $business->status !== BusinessStatus::Active, 404);

        $this->recorder->click($request, $business, $pageLink);

        return redirect()->away($pageLink->url)->setStatusCode(302)->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    /** An offer's "see on the menu" link: counted as a click (type offer), then sent on. Only live offers. */
    public function offer(Request $request, int $offer): RedirectResponse
    {
        [$model, $business] = $this->tenant->asPlatform(function () use ($offer) {
            $model = \App\Models\Offer::find($offer);

            return [$model, $model ? Business::find($model->business_id) : null];
        });
        abort_if(! $model || ! $business || (! $model->link_url && ! $model->menu_item_id) || $model->state() !== 'live' || $business->status !== BusinessStatus::Active, 404);

        $url = $model->link_url ?: route('menu.show', $business->slug).'#item-'.$model->menu_item_id;
        $this->recorder->clickUrl($request, $business, 'offer', $url, $model->id);

        return redirect()->away($url)->setStatusCode(302)->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    /** page.js reports which offers were on screen. Only live offers of one active business are counted. */
    public function offersShown(Request $request): \Illuminate\Http\Response
    {
        $ids = array_slice(array_unique(array_filter(array_map('intval', explode(',', (string) $request->input('ids'))))), 0, \App\Models\Offer::MAX);
        $this->tenant->asPlatform(function () use ($request, $ids) {
            $live = \App\Models\Offer::whereIn('id', $ids)->get()->filter(fn ($o) => $o->state() === 'live');
            $business = $live->pluck('business_id')->unique()->count() === 1 ? Business::find($live->first()->business_id) : null;
            if ($business && $business->status === BusinessStatus::Active) {
                $this->recorder->offersShown($request, $business, $live->pluck('id')->all());
            }
        });

        return response()->noContent()->header('Cache-Control', 'no-store');
    }

    private function resolve(Request $request, ?NfcCard $card, ?QrCode $qr, string $source, ?int $counter, ?int $previous = null): Response
    {
        if (! $card || $card->status !== 'active' || ! $card->business) {
            return $this->inactive();
        }

        if ($card->purpose === 'loyalty') {
            return $this->loyaltyTap($request, $card->business, $card, null, $source, $counter, $previous);
        }

        return $this->go($request, $card->business, $card->destination_url, $source, $card, $qr, $counter, $card->purpose);
    }

    private function go(Request $request, Business $business, ?string $destination, string $source, ?NfcCard $card, ?QrCode $qr, ?int $counter = null, string $purpose = 'main_page'): Response
    {
        if ($business->status === BusinessStatus::Archived) {
            return $this->inactive();
        }

        if ($business->status === BusinessStatus::Active) {
            $this->recorder->visit($request, $business, $source, $card, $qr, $counter);
        }

        // src= tells the page this visit was already counted here (so it is not counted twice as "direct").
        // A business card opens its own screen once a file was uploaded; until then, the website.
        $screen = $purpose === 'business_card' && $business->business_card ? 'page.card' : 'page.show';
        $target = $destination ?: route($screen, ['slug' => $business->slug, 'src' => $source]);

        return redirect()->away($target)->setStatusCode(302)->withHeaders(['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer']);
    }

    /**
     * Loyalty card / loyalty QR: issue a temporary single-use URL (30–60 s) and send the phone there, so the
     * permanent card address does not stay in the address bar. The point itself needs the customer's PIN.
     */
    private function loyaltyTap(Request $request, ?Business $business, ?NfcCard $card, ?QrCode $qr, string $source, ?int $counter, ?int $previous, bool $signed = false): Response
    {
        if (! $business || $business->status !== BusinessStatus::Active) {
            return $this->inactive();
        }
        $this->recorder->visit($request, $business, $source, $card, $qr, $counter);

        if (! $this->loyalty->enabled($business)) {
            return response()->view('public.card-notice', ['business' => $business, 'message' => __('nfc.public.loyalty_not_ready')], 200)->header('Cache-Control', 'no-store');
        }

        $raw = $this->loyalty->issueToken($request, $business, $card, $qr, $source, $counter, $previous, $signed);
        if ($raw === null) {
            return response()->view('public.card-notice', ['business' => $business, 'message' => __('loyalty.public.tap_refused')], 403)->header('Cache-Control', 'no-store');
        }

        return redirect()->away(route('loyalty.tap', $raw))->setStatusCode(302)->withHeaders(['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer']);
    }

    private function inactive(): Response
    {
        return response()->view('public.card-notice', ['business' => null, 'message' => __('nfc.public.inactive')], 404)->header('Cache-Control', 'no-store');
    }

    /** NTAG 213/215 counter mirror: 6 hex characters, appended by the chip as ?c=…  */
    private function chipCounter(Request $request): ?int
    {
        $c = (string) $request->query('c', '');

        return preg_match('/^[0-9a-fA-F]{6}$/', $c) ? hexdec($c) : null;
    }
}
