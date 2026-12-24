<?php

namespace App\Http\Controllers;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Page;
use App\Models\PageVersion;
use App\Services\Website\SiteImporter;
use App\Services\Website\WidgetInjector;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Files of an uploaded website design (index.html + its CSS, JS, fonts, images…), sessionless.
 *
 * - The entry page gets the ASTREA blocks and links injected and is served with the sandbox policy
 *   (opaque origin: it can never read platform cookies, storage or other businesses' data).
 * - Every other file is served from the private disk by extension, with nosniff; HTML/SVG files also get
 *   the sandbox policy so opening one directly cannot run with the platform's origin.
 * - Live files: only for the business's CURRENT published version. Draft files: only through a
 *   short-lived HMAC link made for the editor preview.
 */
class SiteFileController extends Controller
{
    public const TYPES = [
        'html' => 'text/html; charset=UTF-8', 'htm' => 'text/html; charset=UTF-8', 'css' => 'text/css; charset=UTF-8',
        'js' => 'text/javascript; charset=UTF-8', 'mjs' => 'text/javascript; charset=UTF-8', 'json' => 'application/json',
        'map' => 'application/json', 'txt' => 'text/plain; charset=UTF-8', 'xml' => 'application/xml', 'webmanifest' => 'application/manifest+json',
        'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif',
        'webp' => 'image/webp', 'avif' => 'image/avif', 'ico' => 'image/x-icon', 'bmp' => 'image/bmp',
        'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf', 'eot' => 'application/vnd.ms-fontobject',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg', 'wav' => 'audio/wav',
        'vtt' => 'text/vtt', 'pdf' => 'application/pdf',
    ];

    public const DRAFT_MINUTES = 120;

    public function __construct(private TenantContext $tenant, private WidgetInjector $injector, private SiteImporter $importer)
    {
    }

    public function published(string $slug, int $version, string $path): Response
    {
        $business = Business::where('slug', $slug)->first();
        abort_if(! $business || $business->status !== BusinessStatus::Active, 404);

        $row = $this->tenant->forBusiness($business->id, function () use ($business, $version) {
            $page = Page::where('business_id', $business->id)->first();

            return $page && $page->published_version_id === $version ? PageVersion::with('links')->find($version) : null;
        });
        abort_if(! $row || $row->mode !== 'custom_html', 404);

        return $this->serve($business, $row, $path, false);
    }

    public function draft(int $version, int $expires, string $sig, string $path): Response
    {
        abort_if($expires < now()->timestamp || ! hash_equals(self::signature($version, $expires), $sig), 403);

        $row = $this->tenant->asPlatform(fn () => PageVersion::with('links')->find($version));
        abort_if(! $row || $row->mode !== 'custom_html' || $row->status !== 'draft', 404);
        $business = $this->tenant->asPlatform(fn () => Business::find($row->business_id));
        abort_unless($business, 404);

        return $this->tenant->forBusiness($business->id, fn () => $this->serve($business, $row, $path, true));
    }

    /** An uploaded loyalty card. The key is unguessable and the files hold no customer data; the page sends the visit count in. */
    public function card(\App\Services\Loyalty\CardDesignService $cards, int $business, string $key, string $path): Response
    {
        $business = $this->tenant->asPlatform(fn () => Business::find($business));
        $custom = $business ? $cards->of($business)['custom'] : null;
        $path = $this->importer->normalise($path);
        abort_if(! $custom || ! hash_equals($custom['key'], $key) || $path === null || $path === '', 404);

        $entry = $custom['root'] ? substr($custom['path'], strlen($custom['root']) + 1) : 'index.html';
        if ($path === $entry) {
            return response($cards->withReader((string) Storage::disk('local')->get($custom['path']), $custom['own_look']), 200, PublicPageController::sandboxHeaders());
        }
        abort_unless($custom['root'], 404);

        return $this->file($custom['root'], $path, false);
    }

    /** The uploaded business card screen (DOMAIN/slug/card shows it in a sandboxed frame). Only the current file of an active business. */
    public function businessCard(\App\Services\Website\BusinessCardService $cards, int $business, string $key, string $path): Response
    {
        $business = $this->tenant->asPlatform(fn () => Business::find($business));
        $card = $business?->status === BusinessStatus::Active ? $business->business_card : null;
        $path = $this->importer->normalise($path);
        abort_if(! $card || ! hash_equals($card['key'], $key) || $path === null || $path === '', 404);

        if ($path === $cards::entry($card)) {
            app()->setLocale(in_array($business->default_locale, ['en', 'ar'], true) ? $business->default_locale : 'en');

            return response($cards->html($business), 200, PublicPageController::sandboxHeaders());
        }
        abort_unless($card['root'], 404);

        return $this->file($card['root'], $path, false);
    }

    public static function entryName(PageVersion $version): string
    {
        return $version->asset_root ? substr((string) $version->custom_html_path, strlen($version->asset_root) + 1) : 'index.html';
    }

    public static function publishedUrl(Business $business, PageVersion $version): string
    {
        return self::onSandboxHost("/_site/{$business->slug}/{$version->id}/".self::entryName($version));
    }

    public static function draftUrl(PageVersion $version): string
    {
        $expires = now()->addMinutes(self::DRAFT_MINUTES)->timestamp;

        return self::onSandboxHost("/_sandbox/d/{$version->id}/{$expires}/".self::signature($version->id, $expires).'/'.self::entryName($version));
    }

    public static function signature(int $version, int $expires): string
    {
        return substr(hash_hmac('sha256', "site-draft|{$version}|{$expires}", (string) config('app.key')), 0, 32);
    }

    private function serve(Business $business, PageVersion $version, string $path, bool $draft): Response
    {
        $path = $this->importer->normalise($path);
        abort_if($path === null || $path === '', 404);

        if ($path === self::entryName($version)) {
            $html = (string) Storage::disk('local')->get((string) $version->custom_html_path);
            $result = $this->injector->inject($html, $business, $version, $draft);

            return response($result['html'], 200, PublicPageController::sandboxHeaders());
        }

        abort_unless($version->asset_root, 404);

        return $this->file($version->asset_root, $path, $draft);
    }

    /** One static file of a design. $path is already normalised. */
    private function file(string $root, string $path, bool $draft): Response
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $file = $root.'/'.$path;
        abort_unless(isset(self::TYPES[$ext]) && Storage::disk('local')->exists($file), 404);

        $headers = [
            'Content-Type' => self::TYPES[$ext],
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $draft ? 'no-store' : 'public, max-age=300',
            // The design runs in an opaque (sandboxed) origin: fonts and module scripts need CORS to load.
            'Access-Control-Allow-Origin' => '*',
            'Referrer-Policy' => 'no-referrer',
        ];
        if (in_array($ext, ['html', 'htm', 'svg'], true)) {
            $headers = array_merge($headers, PublicPageController::sandboxHeaders(), ['Content-Type' => self::TYPES[$ext]]);
        }

        return response(Storage::disk('local')->get($file), 200, $headers);
    }

    private static function onSandboxHost(string $relative): string
    {
        return rtrim((string) (config('astrea.sandbox_url') ?: config('app.url')), '/').$relative;
    }
}
