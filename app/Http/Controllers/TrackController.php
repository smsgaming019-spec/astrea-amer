<?php

namespace App\Http\Controllers;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\NfcCard;
use App\Models\Page;
use App\Models\PageLink;
use App\Models\QrCode;
use App\Services\Tracking\VisitRecorder;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Managed redirect addresses printed on cards and QR codes:
 *   /t/{uid}  NFC tap of a card        /q/{code} QR scan (stand-alone code, or the QR printed on a card)
 *   /l/{link} click on a page link
 * Always 302 + no-store: browsers must ask us every time, so destinations can change without reprogramming.
 */
class TrackController extends Controller
{
    public function __construct(private TenantContext $tenant, private VisitRecorder $recorder)
    {
    }

    public function nfc(Request $request, string $uid): Response
    {
        $card = $this->tenant->asPlatform(fn () => NfcCard::with('business')->where('uid', strtolower($uid))->first());
        $counter = $this->chipCounter($request);

        if ($card && $card->status === 'active' && $counter !== null) {
            // NTAG counter mirror: a signal only (not signed). Kept for the loyalty checks of Phase 5.
            $this->tenant->asPlatform(fn () => NfcCard::whereKey($card->id)
                ->where(fn ($q) => $q->whereNull('last_chip_counter')->orWhere('last_chip_counter', '<', $counter))
                ->update(['last_chip_counter' => $counter]));
        }

        return $this->resolve($request, $card, null, 'nfc', $counter);
    }

    public function qr(Request $request, string $code): Response
    {
        $code = strtolower($code);
        $qr = $this->tenant->asPlatform(fn () => QrCode::with('business')->where('code', $code)->first());
        if ($qr) {
            if ($qr->status !== 'active') {
                return $this->inactive();
            }

            return $this->go($request, $qr->business, $qr->destination_url, 'qr', null, $qr);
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

    private function resolve(Request $request, ?NfcCard $card, ?QrCode $qr, string $source, ?int $counter): Response
    {
        if (! $card || $card->status !== 'active' || ! $card->business) {
            return $this->inactive();
        }

        if ($card->purpose === 'loyalty') {
            // The loyalty flow (PIN, points, prizes) is built in Phase 5. Until then the card says so plainly.
            $this->recorder->visit($request, $card->business, $source, $card, null, $counter);

            return response()->view('public.card-notice', ['business' => $card->business, 'message' => __('nfc.public.loyalty_not_ready')], 200)->header('Cache-Control', 'no-store');
        }

        return $this->go($request, $card->business, $card->destination_url, $source, $card, $qr, $counter);
    }

    private function go(Request $request, Business $business, ?string $destination, string $source, ?NfcCard $card, ?QrCode $qr, ?int $counter = null): Response
    {
        if ($business->status === BusinessStatus::Archived) {
            return $this->inactive();
        }

        if ($business->status === BusinessStatus::Active) {
            $this->recorder->visit($request, $business, $source, $card, $qr, $counter);
        }

        // src= tells the page this visit was already counted here (so it is not counted twice as "direct").
        $target = $destination ?: route('page.show', ['slug' => $business->slug, 'src' => $source]);

        return redirect()->away($target)->setStatusCode(302)->withHeaders(['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer']);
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
