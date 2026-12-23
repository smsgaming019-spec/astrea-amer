<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\EntitlementService;
use App\Services\Loyalty\CardDesignService;
use App\Services\PageService;
use App\Support\CardDesign;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Super Admin: how the loyalty card of one business looks — logo, colours, symbol, texts, or an uploaded HTML/ZIP card. */
class LoyaltyCardController extends Controller
{
    public function __construct(private CardDesignService $cards, private PageService $pages, private TenantContext $tenant)
    {
    }

    public function edit(Request $request, EntitlementService $entitlements): View
    {
        $business = $this->target($request);
        $design = $this->cards->of($business);
        $siteLogo = $this->pages->publishedBrand($business)['logo'];

        return view('website.card', [
            'business' => $business,
            'design' => $design,
            'siteLogo' => $siteLogo,
            'on' => $entitlements->isEnabled($business, 'loyalty_card'),
            'sample' => $this->cards->payload($business, $design, 4, __('card.sample_name'), $siteLogo),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $business = $this->target($request);
        $data = $request->validate([
            'mode' => ['required', Rule::in(['ready', 'custom'])],
            'icon' => ['required', Rule::in(array_keys(CardDesign::ICONS))],
            'shape' => ['required', Rule::in(CardDesign::SHAPES)],
            'frame' => ['required', 'boolean'],
            'logo_mode' => ['required', Rule::in(CardDesign::LOGOS)],
            'logo' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp'],
            'title' => ['nullable', 'string', 'max:40'],
            'subtitle' => ['nullable', 'string', 'max:40'],
            'colors' => ['required', 'array:'.implode(',', array_keys(CardDesign::PRESETS['noir']))],
            ...collect(CardDesign::PRESETS['noir'])->mapWithKeys(fn ($v, $k) => ["colors.$k" => ['required', 'regex:/^#[0-9a-fA-F]{6}$/']])->all(),
        ]);
        unset($data['logo']);
        $this->cards->save($business, ['frame' => (bool) $data['frame'], 'title' => $data['title'] ?? null, 'subtitle' => $data['subtitle'] ?? null] + $data, $request->file('logo'), $request->user());

        return redirect()->route('admin.websites.card.edit', $business)->with('status', __('card.saved'));
    }

    public function upload(Request $request): RedirectResponse
    {
        $business = $this->target($request);
        $request->validate(['file' => ['required', 'file', 'max:25600', 'extensions:html,htm,zip']], ['file.extensions' => __('card.file_type')]);
        $this->cards->upload($business, $request->file('file'), $request->user());

        return redirect()->route('admin.websites.card.edit', $business)->with('status', __('card.uploaded'))->with('show_custom', true);
    }

    public function download(Request $request): Response
    {
        $business = $this->target($request);

        return response($this->cards->download($business, $this->pages->publishedBrand($business)['logo']), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$business->slug.'-loyalty-card.html"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function target(Request $request): Business
    {
        $bound = $request->route('business');
        $business = $bound instanceof Business ? $bound : $this->tenant->asPlatform(fn () => Business::find((int) $bound));
        abort_unless($business, 404);

        return $business;
    }
}
