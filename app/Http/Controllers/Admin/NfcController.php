<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SendsQrImage;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\NfcCard;
use App\Models\PageVisit;
use App\Models\QrCode;
use App\Services\Tracking\CardService;
use App\Services\Tracking\DestinationRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Super Admin NFC and QR center: card stock, assignment, destinations, QR codes and their images. */
class NfcController extends Controller
{
    use SendsQrImage;

    public function __construct(private CardService $cards)
    {
    }

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), NfcCard::STATUSES, true) ? $request->query('status') : null;
        $businessId = $request->integer('business') ?: null;
        $q = trim((string) $request->query('q', ''));

        $cards = NfcCard::with('business')
            ->when($status, fn ($x) => $x->where('status', $status))
            ->when($businessId, fn ($x) => $x->where('business_id', $businessId))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('uid', 'like', '%'.addcslashes(strtolower($q), '%_\\').'%')->orWhere('label', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->latest('id')->paginate(50)->withQueryString();

        $qrCodes = QrCode::with('business')->when($businessId, fn ($x) => $x->where('business_id', $businessId))->latest('id')->limit(100)->get();

        return view('admin.nfc.index', [
            'cards' => $cards, 'qrCodes' => $qrCodes, 'status' => $status, 'businessId' => $businessId, 'q' => $q,
            'counts' => NfcCard::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'businesses' => $this->businessOptions(),
        ]);
    }

    public function create(): View
    {
        return view('admin.nfc.create', ['businesses' => $this->businessOptions()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'count' => ['required', 'integer', 'min:1', 'max:'.CardService::MAX_BATCH],
            'purpose' => ['required', Rule::in(NfcCard::PURPOSES)],
            'chip_type' => ['required', Rule::in(NfcCard::CHIPS)],
            'card_color' => ['required', Rule::in(NfcCard::COLORS)],
            'form' => ['required', Rule::in(NfcCard::FORMS)],
            'label' => ['nullable', 'string', 'max:80'],
            'business_id' => ['nullable', 'integer', Rule::exists('businesses', 'id')->whereNull('deleted_at')],
        ]);
        $business = ! empty($data['business_id']) ? Business::find($data['business_id']) : null;
        $made = $this->cards->createBatch((int) $data['count'], $data, $business, $request->user());

        return redirect()->route('admin.nfc.index', array_filter(['business' => $business?->id]))
            ->with('success', trans_choice('nfc.batch_created', $made->count(), ['n' => $made->count()]));
    }

    /** CSV of card addresses for the person programming the chips and printing the QR codes. */
    public function export(Request $request): Response
    {
        $cards = NfcCard::with('business')
            ->when(in_array($request->query('status'), NfcCard::STATUSES, true), fn ($x) => $x->where('status', $request->query('status')))
            ->when($request->integer('business'), fn ($x) => $x->where('business_id', $request->integer('business')))
            ->orderBy('id')->limit(5000)->get();

        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['card_id', 'nfc_url', 'printed_qr_url', 'purpose', 'chip', 'color', 'form', 'status', 'business', 'label']);
        foreach ($cards as $c) {
            fputcsv($out, [$c->uid, $c->tapUrl(), $c->printedQrUrl(), $c->purpose, $c->chip_type, $c->card_color, $c->form, $c->status, $c->business?->slug, $c->label]);
        }
        rewind($out);

        return response((string) stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="astrea-cards-'.now()->format('Ymd-His').'.csv"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function show(NfcCard $card): View
    {
        $visits = PageVisit::where('nfc_card_id', $card->id);

        return view('admin.nfc.show', [
            'card' => $card->load('business'),
            'stats' => [
                'nfc' => (clone $visits)->where('source', 'nfc')->count(),
                'qr' => (clone $visits)->where('source', 'qr')->count(),
                'nfc_30' => (clone $visits)->where('source', 'nfc')->where('visited_at', '>=', now()->subDays(30))->count(),
                'qr_30' => (clone $visits)->where('source', 'qr')->where('visited_at', '>=', now()->subDays(30))->count(),
                'last' => (clone $visits)->max('visited_at'),
            ],
            'history' => AuditLog::where('subject_type', $card->getMorphClass())->where('subject_id', $card->id)->latest('id')->limit(50)->get(),
            'businesses' => $this->businessOptions(),
        ]);
    }

    public function update(Request $request, NfcCard $card): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:80'],
            'destination_url' => ['nullable', new DestinationRule],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->cards->update($card, $data, $request->user());

        return back()->with('success', __('nfc.card_saved'));
    }

    public function assign(Request $request, NfcCard $card): RedirectResponse
    {
        $data = $request->validate([
            'business_id' => ['required', 'integer', Rule::exists('businesses', 'id')->whereNull('deleted_at')],
            'purpose' => ['required', Rule::in(NfcCard::PURPOSES)],
        ]);
        $this->cards->assign($card, Business::findOrFail($data['business_id']), $data['purpose'], $request->user());

        return back()->with('success', __('nfc.card_assigned'));
    }

    public function unassign(Request $request, NfcCard $card): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $this->cards->unassign($card, $request->user(), $data['reason']);

        return back()->with('success', __('nfc.card_unassigned'));
    }

    public function status(Request $request, NfcCard $card): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive', 'lost'])],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $this->cards->setStatus($card, $data['status'], $request->user(), $data['reason'] ?? null);

        return back()->with('success', __('nfc.status_saved'));
    }

    public function cardQr(NfcCard $card, string $format): Response
    {
        return $this->qrDownload($card->printedQrUrl(), $format, 'astrea-card-'.$card->uid);
    }

    public function storeQr(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_id' => ['required', 'integer', Rule::exists('businesses', 'id')->whereNull('deleted_at')],
            'label' => ['required', 'string', 'max:80'],
            'destination_url' => ['nullable', new DestinationRule],
        ]);
        $this->cards->createQr(Business::findOrFail($data['business_id']), $data, $request->user());

        return redirect()->route('admin.nfc.index', ['business' => $data['business_id']])->with('success', __('nfc.qr_created'));
    }

    public function updateQr(Request $request, QrCode $qr): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:80'],
            'destination_url' => ['nullable', new DestinationRule],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        $this->cards->updateQr($qr, $data, $request->user());

        return back()->with('success', __('nfc.qr_saved'));
    }

    public function qrImage(QrCode $qr, string $format): Response
    {
        return $this->qrDownload($qr->url(), $format, 'astrea-qr-'.$qr->code);
    }

    private function businessOptions()
    {
        return Business::orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'slug'])->pluck('label', 'id');
    }
}
