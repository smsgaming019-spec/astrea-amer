<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\Price;
use App\Services\Tracking\QrImage;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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

    public function nfc(Request $request): View
    {
        return $this->page($request, 'nfc');
    }

    public function features(Request $request): View
    {
        return $this->page($request, 'features', ['bundles' => $this->activeBundles()->keyBy('key')]);
    }

    /** Interactive bundle demos: fixed sample data, played in the browser. Nothing is read from or written to any business. */
    public function demos(Request $request): View
    {
        return $this->page($request, 'demos', ['bundles' => $this->activeBundles()->keyBy('key')]);
    }

    public function demo(Request $request, string $bundle): View
    {
        $view = $this->page($request, 'demo', ['bundle' => $bundle]);

        return $view->with('demo', \App\Support\Demo\DemoData::forBundle($bundle))
            ->with('bundleModel', $this->activeBundles()->firstWhere('key', $bundle));
    }

    private function page(Request $request, string $view, array $data = []): View
    {
        app()->setLocale($request->query('lang') === 'ar' ? 'ar' : 'en');

        return view('site.'.$view, $data + [
            'page' => $view,
            // The QR printed on the 3D card is real: it opens this website.
            'cardQr' => Cache::remember('site.card-qr.'.md5((string) config('app.url')), 86400, fn () => 'data:image/svg+xml;base64,'.base64_encode(app(QrImage::class)->render(rtrim((string) config('app.url'), '/').'/', 'svg', 512))),
        ]);
    }

    private function activeBundles()
    {
        return $this->tenant->asPlatform(fn () => Bundle::with('features')->where('is_active', true)->orderBy('sort')->get());
    }
}
