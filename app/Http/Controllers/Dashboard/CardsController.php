<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Concerns\SendsQrImage;
use App\Http\Controllers\Controller;
use App\Models\NfcCard;
use App\Models\PageVisit;
use App\Models\QrCode;
use App\Services\Tracking\CardService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * The business's cards and QR codes (read only — ASTREA manages them) with QR downloads.
 * Cards and codes are found through the tenant scope, so another business's are simply not found.
 */
class CardsController extends Controller
{
    use SendsQrImage;

    public function index(Request $request, CardService $cards): View
    {
        $business = $request->user()->business()->first();
        $cards->ensureMainQr($business);

        $cardList = NfcCard::orderBy('purpose')->orderBy('id')->get();
        $last = PageVisit::whereIn('nfc_card_id', $cardList->pluck('id'))->selectRaw('nfc_card_id, max(visited_at) as last')->groupBy('nfc_card_id')->pluck('last', 'nfc_card_id');

        return view('dashboard.cards', [
            'business' => $business,
            'cards' => $cardList,
            'lastVisit' => $last,
            'qrCodes' => QrCode::orderByRaw('label is not null')->orderBy('id')->get(),
            // The website's own NFC link + QR (same panel as in the website editor); its actions need page.edit.
            'siteLinks' => $request->user()->hasBusinessPermission('page.edit') ? $cards->ensureWebsiteLinks($business) : null,
            'counts' => $cards->sourceCounts($business),
            'r' => fn (string $name, array $params = []) => route('dashboard.website.'.$name, $params),
        ]);
    }

    public function cardQr(NfcCard $card, string $format): Response
    {
        return $this->qrDownload($card->printedQrUrl(), $format, 'qr-card-'.$card->uid);
    }

    public function qrImage(QrCode $qr, string $format): Response
    {
        abort_unless($qr->status === 'active', 404);

        return $this->qrDownload($qr->url(), $format, 'qr-'.$qr->code);
    }
}
