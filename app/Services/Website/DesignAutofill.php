<?php

namespace App\Services\Website;

use App\Models\Business;
use App\Models\Page;
use App\Models\PageVersion;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MediaService;
use App\Services\PageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Fills EMPTY website fields from an uploaded design (owner request 2026-12-23): the owner writes the
 * Instagram, Facebook, WhatsApp… links, phone, email and logo into the HTML; ASTREA reads them so nobody
 * types them twice. It only reads text: nothing in the design runs, and nothing is fetched from the
 * internet (a logo is taken only from the uploaded files or an inline image).
 *
 * Never overwrites what is already filled in: a link type that already exists, a phone, an email, a
 * description or a logo that is already set stays as it is.
 */
class DesignAutofill
{
    /** Link types recognised by their address. Order matters: the first rule that matches wins. */
    private const LINK_RULES = [
        'whatsapp_group' => '~^chat\.whatsapp\.com$~',
        'whatsapp' => '~^(wa\.me|api\.whatsapp\.com|(www\.)?whatsapp\.com)$~',
        'instagram' => '~(^|\.)(instagram\.com|instagr\.am)$~',
        'facebook' => '~(^|\.)(facebook\.com|fb\.com|fb\.me)$~',
        'tiktok' => '~(^|\.)tiktok\.com$~',
        'google_review' => '~^(search\.google\.com|g\.page)$~',
        'maps' => '~^(maps\.app\.goo\.gl|maps\.google\.[a-z.]+|goo\.gl|(www\.)?google\.[a-z.]+|(www\.)?waze\.com)$~',
    ];

    private const LOGO_EXT = ['png', 'jpg', 'jpeg', 'webp'];

    public function __construct(
        private PageService $pages,
        private MediaService $media,
        private AuditLogger $audit,
    ) {
    }

    /**
     * What the design contains.
     *
     * @return array{links: list<array{type: string, url: string}>, phone: ?string, email: ?string, description: ?string, logo: ?array{kind: string, value: string}}
     */
    public function extract(string $html, ?string $root, string $entryDir = ''): array
    {
        $links = [];
        $phone = $email = null;
        preg_match_all('/<a\b[^>]*?\bhref\s*=\s*(["\'])(.*?)\1/is', $html, $m);
        foreach ($m[2] as $raw) {
            $href = html_entity_decode(trim($raw), ENT_QUOTES | ENT_HTML5);
            if ($phone === null && preg_match('~^tel:\s*([+0-9][0-9 ()./-]{5,24})~i', $href, $t)) {
                $phone = trim(rawurldecode($t[1]));

                continue;
            }
            if ($email === null && preg_match('~^mailto:\s*([^?\s]+)~i', $href, $e) && filter_var(rawurldecode($e[1]), FILTER_VALIDATE_EMAIL)) {
                $email = strtolower(rawurldecode($e[1]));

                continue;
            }
            if (preg_match('~^whatsapp://send\?phone=\+?(\d{8,15})~i', $href, $w)) {
                $href = 'https://wa.me/'.$w[1];
            }
            $type = $this->linkType($href);
            if ($type && ! isset($links[$type]) && strlen($href) <= 500) {
                $links[$type] = ['type' => $type, 'url' => $href];
            }
        }

        $description = null;
        if (preg_match('/<meta\b[^>]*\bname\s*=\s*(["\'])description\1[^>]*>/i', $html, $meta)
            && preg_match('/\bcontent\s*=\s*(["\'])(.*?)\1/is', $meta[0], $c)) {
            $description = mb_substr(trim(html_entity_decode($c[2], ENT_QUOTES | ENT_HTML5)), 0, 1000) ?: null;
        }

        return ['links' => array_values($links), 'phone' => $phone, 'email' => $email, 'description' => $description, 'logo' => $this->findLogo($html, $root, $entryDir)];
    }

    /** The link type for an address, or null when it is not a social / map / review link. */
    public function linkType(string $url): ?string
    {
        if (! preg_match('~^https?://~i', $url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        foreach (self::LINK_RULES as $type => $rule) {
            if (! preg_match($rule, $host)) {
                continue;
            }
            if ($type === 'google_review' && ! str_contains($path.'?'.parse_url($url, PHP_URL_QUERY), 'review')) {
                continue;
            }
            if ($type === 'maps' && (str_starts_with($host, 'goo.gl') || str_contains($host, 'google.')) && ! str_starts_with($host, 'maps.') && ! str_starts_with($path, '/maps')) {
                continue;
            }

            return $type;
        }

        return null;
    }

    /**
     * Fill the empty fields of the business and its draft. Returns what was filled (for the upload report).
     *
     * @return list<string> e.g. ["instagram", "facebook", "phone", "logo"]
     */
    public function apply(Business $business, Page $page, array $found, User $actor): array
    {
        $filled = [];

        DB::transaction(function () use ($business, $page, $found, $actor, &$filled) {
            $draft = PageVersion::with('links')->whereKey($page->draft_version_id)->lockForUpdate()->firstOrFail();

            $existing = $draft->links->sortBy('sort')->values();
            $have = $existing->pluck('type')->all();
            $new = array_values(array_filter($found['links'], fn ($l) => ! in_array($l['type'], $have, true)));
            $new = array_slice($new, 0, max(0, 16 - $existing->count()));
            if ($new) {
                $rows = $existing->map->only(['type', 'url', 'label_en', 'label_ar', 'note_en', 'note_ar', 'icon', 'is_visible'])->all();
                $this->pages->replaceLinks($page, array_merge($rows, array_map(fn ($l) => $l + ['is_visible' => true], $new)), $actor);
                $filled = array_column($new, 'type');
            }

            $info = [];
            if (blank($business->contact_phone) && $found['phone']) {
                $info['contact_phone'] = mb_substr($found['phone'], 0, 40);
            }
            if (blank($business->contact_email) && $found['email'] && strlen($found['email']) <= 255) {
                $info['contact_email'] = $found['email'];
            }
            $byType = array_column($found['links'], 'url', 'type');
            if (blank($business->whatsapp) && isset($byType['whatsapp']) && preg_match('~wa\.me/(\d{8,15})~', $byType['whatsapp'], $w)) {
                $info['whatsapp'] = '+'.$w[1];
            }
            if (blank($business->maps_url) && isset($byType['maps'])) {
                $info['maps_url'] = $byType['maps'];
            }
            if (blank($business->description_en) && blank($business->description_ar) && $found['description']) {
                $info['description_en'] = $found['description'];
            }
            if ($info) {
                $business->forceFill($info)->save();
                $filled = array_merge($filled, array_map(fn ($k) => ['contact_phone' => 'phone', 'contact_email' => 'email', 'description_en' => 'description', 'whatsapp' => 'whatsapp_number', 'maps_url' => 'map_link'][$k], array_keys($info)));
            }

            if (empty($draft->settings['logo']) && $found['logo'] && ($media = $this->storeLogo($business, $found['logo'], $actor))) {
                $this->pages->updateDraft($page, ['logo' => $media->uuid], $actor);
                $filled[] = 'logo';
            }

            if ($filled) {
                $this->audit->log('website.autofilled', $draft, after: ['filled' => $filled], actor: $actor, businessId: $business->id);
            }
        });

        return $filled;
    }

    /** The design's logo: an <img> marked "logo", then the site icon, then a file named logo.* (ZIP only). */
    private function findLogo(string $html, ?string $root, string $entryDir): ?array
    {
        $candidates = [];
        preg_match_all('/<img\b[^>]*>/i', $html, $imgs);
        foreach ($imgs[0] as $tag) {
            if (stripos($tag, 'logo') !== false && preg_match('/\bsrc\s*=\s*(["\'])(.*?)\1/is', $tag, $s)) {
                $candidates[] = trim($s[2]);
            }
        }
        preg_match_all('/<link\b[^>]*\brel\s*=\s*(["\'])[^"\']*(apple-touch-icon|icon)[^"\']*\1[^>]*>/i', $html, $icons);
        foreach ($icons[0] as $tag) {
            if (preg_match('/\bhref\s*=\s*(["\'])(.*?)\1/is', $tag, $s)) {
                $candidates[] = trim($s[2]);
            }
        }

        foreach ($candidates as $src) {
            if (preg_match('~^data:image/(png|jpe?g|webp);base64,([A-Za-z0-9+/=\s]+)$~i', $src, $d)) {
                return ['kind' => 'data', 'value' => $src];
            }
            if ($root !== null && ($path = $this->localFile($root, $entryDir, $src))) {
                return ['kind' => 'file', 'value' => $path];
            }
        }

        if ($root !== null) {
            foreach (Storage::disk('local')->allFiles($root) as $file) {
                if (preg_match('~(^|/)[^/]*logo[^/]*\.(png|jpe?g|webp)$~i', $file)) {
                    return ['kind' => 'file', 'value' => $file];
                }
            }
        }

        return null;
    }

    /** A relative image path inside the uploaded ZIP, or null (no external addresses, no ".."). */
    private function localFile(string $root, string $entryDir, string $src): ?string
    {
        $src = preg_replace('/[?#].*$/', '', $src);
        if ($src === '' || preg_match('~^([a-z][a-z0-9+.-]*:|//|/)~i', $src) || str_contains($src, '..')) {
            return null;
        }
        $ext = strtolower(pathinfo($src, PATHINFO_EXTENSION));
        $path = $root.'/'.ltrim($entryDir.rawurldecode($src), './');

        return in_array($ext, self::LOGO_EXT, true) && Storage::disk('local')->exists($path) ? $path : null;
    }

    /** Store the logo through the media service (re-drawn as WebP, hidden data stripped). Unreadable = skipped. */
    private function storeLogo(Business $business, array $logo, User $actor): ?\App\Models\Media
    {
        $bytes = $logo['kind'] === 'data'
            ? base64_decode(preg_replace('~^data:image/[a-z]+;base64,~i', '', $logo['value']), true)
            : Storage::disk('local')->get($logo['value']);
        if (! is_string($bytes) || $bytes === '' || strlen($bytes) > 5 * 1024 * 1024) {
            return null;
        }
        $tmp = tempnam(sys_get_temp_dir(), 'logo');
        file_put_contents($tmp, $bytes);

        try {
            return $this->media->store($business, new UploadedFile($tmp, 'logo', null, null, true), 'logo', $actor);
        } catch (ValidationException) {
            return null; // not a real image: the owner can still upload a logo by hand
        } finally {
            @unlink($tmp);
        }
    }
}
