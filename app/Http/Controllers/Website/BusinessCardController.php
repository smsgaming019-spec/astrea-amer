<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Concerns\SendsQrImage;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\Tracking\CardService;
use App\Services\Website\BusinessCardService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/** The "Business card" box of the website editor (Super Admin: any business; owner/staff: their own, without uploads). */
class BusinessCardController extends Controller
{
    use ResolvesWebsite;
    use SendsQrImage;

    public function __construct(private BusinessCardService $service, private CardService $cards, private TenantContext $tenant)
    {
    }

    /** Super Admin only, like the website design upload. */
    public function upload(Request $request): JsonResponse|RedirectResponse
    {
        [$business, $admin] = $this->context($request);
        abort_unless($admin, 403);
        $request->validate(['card_file' => ['required', 'file', 'max:25600', 'extensions:html,htm,zip']], ['card_file.extensions' => __('website.bcard.file_type')]);
        $file = $request->file('card_file');
        if (strtolower($file->getClientOriginalExtension()) !== 'zip' && $file->getSize() > 2048 * 1024) {
            throw ValidationException::withMessages(['card_file' => __('website.bcard.file_big')]);
        }
        try {
            $this->service->upload($business, $file, $request->user());
        } catch (ValidationException $e) { // the importer names its field "file"
            throw ValidationException::withMessages(['card_file' => collect($e->errors())->flatten()->all()]);
        }

        return $this->done($request, $business, $admin, __('website.bcard.uploaded'));
    }

    public function remove(Request $request): JsonResponse|RedirectResponse
    {
        [$business, $admin] = $this->context($request);
        abort_unless($admin, 403);
        $this->service->remove($business, $request->user());

        return $this->done($request, $business, $admin, __('website.bcard.removed'));
    }

    /** What the business card opens right now. Nothing is counted. */
    public function test(Request $request): RedirectResponse
    {
        [$business] = $this->context($request);
        $nfc = $this->cards->ensureBusinessCardLinks($business)['nfc'];

        return redirect()->away($nfc->destination_url ?: route($business->business_card ? 'page.card' : 'page.show', ['slug' => $business->slug, 'src' => 'test']));
    }

    public function qr(Request $request): Response
    {
        $format = (string) $request->route('format');
        abort_unless(in_array($format, ['png', 'svg'], true), 404);
        [$business] = $this->context($request);

        return $this->qrDownload($this->cards->ensureBusinessCardLinks($business)['qr']->url(), $format, 'qr-business-card-'.$business->slug);
    }

    private function done(Request $request, Business $business, bool $admin, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            $request->session()->flash('success', $message);

            return response()->json(['ok' => true, 'message' => $message, 'reload' => true, 'focus_id' => 'business-card']);
        }

        return redirect()->to($this->route($business, $admin, 'edit').'#business-card')->with('success', $message);
    }
}
