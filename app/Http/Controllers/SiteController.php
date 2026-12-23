<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\Price;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The ASTREA marketing website. Sessionless (no cookies), English by default, Arabic with ?lang=ar.
 * Every number shown comes from the database (prices) or is a fixed product fact; nothing is invented.
 */
class SiteController extends Controller
{
    public function __construct(private TenantContext $tenant)
    {
    }

    public function home(Request $request): View
    {
        return $this->page($request, 'home', ['bundles' => $this->activeBundles()]);
    }

    public function products(Request $request): View
    {
        return $this->page($request, 'products');
    }

    public function how(Request $request): View
    {
        return $this->page($request, 'how');
    }

    public function bundles(Request $request): View
    {
        $prices = $this->tenant->asPlatform(fn () => Price::whereNull('active_to')->orderBy('amount')->get());

        return $this->page($request, 'bundles', [
            'bundles' => $this->activeBundles(),
            'basePrices' => $prices->whereNull('bundle_id')->values(),
            'bundlePrices' => $prices->whereNotNull('bundle_id')->groupBy('bundle_id'),
        ]);
    }

    public function about(Request $request): View
    {
        return $this->page($request, 'about');
    }

    public function faq(Request $request): View
    {
        return $this->page($request, 'faq');
    }

    public function contact(Request $request): View
    {
        return $this->page($request, 'contact', [
            'email' => config('astrea.contact_email'),
            'phone' => config('astrea.contact_phone'),
        ]);
    }

    /** Privacy policy and terms of use: fixed text in the 'legal' block of lang/{en,ar}/web.php. */
    public function privacy(Request $request): View
    {
        return $this->page($request, 'legal', ['doc' => 'privacy', 'email' => config('astrea.privacy_email') ?: config('astrea.contact_email')]);
    }

    public function terms(Request $request): View
    {
        return $this->page($request, 'legal', ['doc' => 'terms', 'email' => config('astrea.privacy_email') ?: config('astrea.contact_email')]);
    }

    /** NFC technology now lives on How it works (new design, 2026-12-19). */
    public function nfc(Request $request): RedirectResponse
    {
        return $this->moved($request, 'site.how', 'nfc');
    }

    /** Features now live on Bundles & pricing. */
    public function features(Request $request): RedirectResponse
    {
        return $this->moved($request, 'site.bundles', 'features');
    }

    /** Interactive bundle demos: fixed sample data, played in the browser. Nothing is read from or written to any business. */
    public function demos(Request $request): View
    {
        // ?embed=<bundle>: one demo alone, framed inside the owner dashboard (same origin only).
        $embed = in_array($request->query('embed'), ['essential', 'loyalty', 'marketing', 'engagement'], true) ? $request->query('embed') : null;

        return $this->page($request, 'demos', ['embed' => $embed]);
    }

    /** Each bundle demo is now a tab on the Demos page; old links (owner dashboard, printed material) still work. */
    public function demo(Request $request, string $bundle): RedirectResponse
    {
        return $this->moved($request, 'site.demos', $bundle);
    }

    private function moved(Request $request, string $route, string $anchor): RedirectResponse
    {
        $params = $request->query('lang') === 'ar' ? ['lang' => 'ar'] : [];

        return redirect()->to(route($route, $params).'#'.$anchor, 301);
    }

    private function page(Request $request, string $view, array $data = []): View
    {
        app()->setLocale($request->query('lang') === 'ar' ? 'ar' : 'en');

        return view('site.'.$view, $data + ['page' => $view]);
    }

    private function activeBundles()
    {
        return $this->tenant->asPlatform(fn () => Bundle::with('features')->where('is_active', true)->orderBy('sort')->get());
    }
}
