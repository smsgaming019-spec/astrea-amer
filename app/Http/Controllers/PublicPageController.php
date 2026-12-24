<?php

namespace App\Http\Controllers;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Page;
use App\Models\PageVersion;
use App\Services\Tracking\VisitRecorder;
use App\Services\EntitlementService;
use App\Services\Marketing\PageComposer;
use App\Services\Website\MenuService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * The public business page at DOMAIN/slug. Visitors only ever see the published version.
 * Sessionless: no cookies are set for visitors. Custom HTML is shown only inside a sandbox.
 */
class PublicPageController extends Controller
{
    public const SLUG_PATTERN = '[a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?';

    public function __construct(private TenantContext $tenant)
    {
    }

    public function show(Request $request, string $slug): Response
    {
        $business = Business::where('slug', $slug)->first();
        abort_if(! $business || $business->status === BusinessStatus::Archived, 404);

        $this->useLocale($request, $business);

        if ($business->status !== BusinessStatus::Active) {
            return response()->view('public.unavailable', ['business' => $business], 503)->header('Retry-After', '3600');
        }

        $version = $this->publishedVersion($business);
        abort_if(! $version, 404);

        // Visits through a card or QR code were already counted by TrackController (?src=nfc|qr).
        if (! in_array($request->query('src'), ['nfc', 'qr', 'test'], true)) {
            app(VisitRecorder::class)->visit($request, $business, 'direct');
        }

        return response()->view('public.page', [
            'business' => $business,
            'version' => $version,
            'preview' => false,
            'embedUrl' => $version->mode === 'custom_html' ? SiteFileController::publishedUrl($business, $version) : null,
        ]);
    }

    /** The business card screen: the uploaded design in a sandboxed frame. Without a file, the website. */
    public function card(Request $request, string $slug): Response
    {
        $business = Business::where('slug', $slug)->first();
        abort_if(! $business || $business->status === BusinessStatus::Archived, 404);
        $this->useLocale($request, $business);
        if ($business->status !== BusinessStatus::Active) {
            return response()->view('public.unavailable', ['business' => $business], 503)->header('Retry-After', '3600');
        }
        if (! $business->business_card) {
            return redirect()->route('page.show', $slug)->header('Cache-Control', 'no-store');
        }
        if (! in_array($request->query('src'), ['nfc', 'qr', 'test'], true)) {
            app(VisitRecorder::class)->visit($request, $business, 'direct');
        }

        return response()->view('public.business-card', [
            'business' => $business,
            'embedUrl' => \App\Services\Website\BusinessCardService::fileUrl($business),
            'logo' => $this->publishedVersion($business)?->settings['logo'] ?? null,
        ]);
    }

    /** The full digital menu. Needs an active business, a published website, the menu feature and at least one product. */
    public function menu(Request $request, string $slug, PageComposer $composer, MenuService $menus, EntitlementService $entitlements): Response
    {
        $business = Business::where('slug', $slug)->first();
        abort_if(! $business || $business->status !== BusinessStatus::Active || ! $entitlements->isEnabled($business, 'menu'), 404);
        $version = $this->publishedVersion($business);
        abort_if(! $version, 404);

        $this->useLocale($request, $business);
        $now = $composer->compose($business, $version->settings ?? []);
        $menu = $menus->visible($business, $now['offers'], $now['event']);
        abort_if($menu->isEmpty(), 404);

        return response()->view('public.menu', ['business' => $business, 'menu' => $menu, 'look' => $now['look'], 'logo' => $version->settings['logo'] ?? null]);
    }

    /** Published custom HTML, served with a sandbox policy: it gets an opaque origin and cannot read anything of the platform. */
    public function embed(string $slug): Response
    {
        $business = Business::where('slug', $slug)->first();
        abort_if(! $business || $business->status !== BusinessStatus::Active, 404);

        $version = $this->publishedVersion($business);
        abort_if(! $version || $version->mode !== 'custom_html' || ! $version->custom_html_path, 404);

        // Older address: the design (and its files) now live under /_site/…
        return redirect()->away(SiteFileController::publishedUrl($business, $version))->setStatusCode(302);
    }

    /** Draft custom HTML for the editor preview. Reached only through a short-lived signed link. */
    public function draftEmbed(int $version): Response
    {
        $version = $this->tenant->asPlatform(fn () => PageVersion::find($version));
        abort_if(! $version || $version->mode !== 'custom_html' || ! $version->custom_html_path, 404);

        return redirect()->away(SiteFileController::draftUrl($version))->setStatusCode(302);
    }

    public static function sandboxHeaders(): array
    {
        $ancestors = trim("'self' ".config('app.url'));

        return [
            'Content-Type' => 'text/html; charset=UTF-8',
            // No allow-same-origin: the HTML runs in an opaque origin (no cookies, no storage, no platform DOM).
            'Content-Security-Policy' => "sandbox allow-scripts allow-popups allow-popups-to-escape-sandbox; frame-ancestors {$ancestors}",
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'no-store',
        ];
    }

    public static function draftEmbedUrl(PageVersion $version): string
    {
        return SiteFileController::draftUrl($version);
    }

    private function embedUrl(Business $business): string
    {
        return self::onSandboxHost(route('page.embed', $business->slug, false));
    }

    /** In production, custom HTML can live on its own origin (ASTREA_SANDBOX_URL) for full isolation. */
    private static function onSandboxHost(string $relative): string
    {
        $base = rtrim((string) (config('astrea.sandbox_url') ?: config('app.url')), '/');

        return $base.$relative;
    }

    private function sandboxed(string $html): Response
    {
        return response($html, 200, self::sandboxHeaders());
    }

    private function publishedVersion(Business $business): ?PageVersion
    {
        return $this->tenant->forBusiness($business->id, function () use ($business) {
            $page = Page::where('business_id', $business->id)->first();

            return $page?->published_version_id ? PageVersion::with('links')->find($page->published_version_id) : null;
        });
    }

    private function useLocale(Request $request, Business $business): void
    {
        $lang = $request->query('lang');
        app()->setLocale(in_array($lang, ['en', 'ar'], true) ? $lang : ($business->default_locale ?: 'en'));
    }
}
