<?php

namespace App\Services\Website;

use App\Models\Business;
use App\Models\PageVersion;
use App\Support\Widgets;
use Illuminate\Support\Facades\Vite;

/**
 * Puts ASTREA feature blocks and managed links into an UPLOADED design, at serve time.
 *
 * Works on the text of the document (no HTML parser round-trip), so the uploaded design keeps every byte
 * it had: markup, inline SVG, scripts and animations stay exactly as uploaded. It only:
 * - sets href on elements marked data-astrea-link="<name>" to the bound ASTREA link (tracked on the live site);
 * - inserts each switched-on feature block ONCE: into its data-astrea-slot="<key>" when the design has one,
 *   otherwise at the chosen position (top: after the first header/section; middle: before the menu button or
 *   after the second section; bottom: before the footer). If none of those exist it goes at the start/end of <body>;
 * - adds the scoped widgets.css and the small page.js only when a block was placed.
 *
 * The result is still served only inside the sandbox (opaque origin).
 */
class WidgetInjector
{
    public function __construct(private SiteRenderer $renderer)
    {
    }

    /** @return array{html: string, placed: array<string, string>} placed: unit key => "slot" or position */
    public function inject(string $html, Business $business, PageVersion $version, bool $preview): array
    {
        $settings = $version->settings ?? [];
        $original = $html;
        $html = $this->bindLinks($html, $version, $settings, $preview);

        $w = $this->renderer->widgets($business, $settings, $preview);
        $inserts = []; // [offset, order, html]
        $placed = [];
        $order = 0;

        // Links have priority (owner 2026-12-23): every visible link the design has no button for is shown in
        // one ASTREA links block, in its data-astrea-slot="links" or right after the design's header.
        $rest = $this->unboundLinks($original, $version, $settings);
        if ($rest->isNotEmpty()) {
            $block = view('public._links-block', ['links' => $rest, 'preview' => $preview])->render();
            $offset = $this->slotOffset($html, 'links');
            $placed['links'] = $offset !== null ? 'slot' : 'top';
            $inserts[] = [$offset ?? $this->positionOffset($html, 'top'), $order++, $block];
        }

        foreach (Widgets::POSITIONS as $position) {
            foreach (Widgets::at($position, $w['state'], $w['visible']) as $unit) {
                $block = view('public._widget', ['key' => $unit, 'w' => $w, 'business' => $business, 'preview' => $preview, 'injected' => true])->render();
                if (trim(strip_tags($block, '<img><section><a>')) === '' && ! str_contains($block, 'editor-empty')) {
                    continue;
                }
                $slotNames = $unit === 'feedback' ? ['feedback', 'review', 'survey'] : [$unit];
                $offset = null;
                foreach ($slotNames as $slot) {
                    $offset = $this->slotOffset($html, $slot);
                    if ($offset !== null) {
                        $placed[$unit] = 'slot';
                        break;
                    }
                }
                if ($offset === null) {
                    $offset = $this->positionOffset($html, $position);
                    $placed[$unit] = $position;
                }
                $inserts[] = [$offset, $order++, $block];
            }
        }

        if ($inserts) {
            // Insert from the end so earlier offsets stay valid; same offset keeps the planned order.
            usort($inserts, fn ($a, $b) => [$b[0], $b[1]] <=> [$a[0], $a[1]]);
            foreach ($inserts as [$offset, , $block]) {
                $html = substr($html, 0, $offset).$block.substr($html, $offset);
            }
            $html = $this->addAssets($html, $w['look']['colors'] ?? []);
        }

        return ['html' => $html, 'placed' => $placed];
    }

    /**
     * Business card screen: only the links. The design's own buttons are bound and tracked; the rest appear in
     * one links block, in data-astrea-slot="links" or below the card (a card comes first, unlike a website).
     */
    public function injectLinks(string $html, PageVersion $version): string
    {
        $rest = $this->unboundLinks($html, $version, []);
        $html = $this->bindLinks($html, $version, [], false);
        if ($rest->isEmpty()) {
            return $html;
        }
        $offset = $this->slotOffset($html, 'links') ?? $this->positionOffset($html, 'bottom');
        $html = substr($html, 0, $offset).view('public._links-block', ['links' => $rest, 'preview' => false])->render().substr($html, $offset);

        return $this->addAssets($html, $version->settings['colors'] ?? []);
    }

    /** Point data-astrea-link="<name>" elements at the bound ASTREA link. Unbound or hidden links are left as designed. */
    private function bindLinks(string $html, PageVersion $version, array $settings, bool $preview): string
    {
        $links = $version->links->where('is_visible', true);
        if ($links->isEmpty()) {
            return $html;
        }
        $bindings = (array) ($settings['bindings'] ?? []);

        $html = preg_replace_callback('/<(a|button)\b([^>]*?)\bdata-astrea-link\s*=\s*(["\'])([a-z0-9_-]+)\3([^>]*)>/i', function ($m) use ($links, $bindings, $preview) {
            $name = strtolower($m[4]);
            $target = $bindings[$name] ?? $name;
            $link = $links->firstWhere('type', $target) ?? $links->first(fn ($l) => 'link-'.$l->sort === $target);
            if (! $link) {
                return $m[0];
            }
            $url = e($preview ? $link->url : route('track.link', $link->id));
            $attrs = $m[2].'data-astrea-link='.$m[3].$m[4].$m[3].$m[5];
            if (strtolower($m[1]) === 'a') {
                $attrs = preg_replace('/\s\bhref\s*=\s*(["\']).*?\1/is', '', $attrs);
                $attrs = preg_replace('/\s\btarget\s*=\s*(["\']).*?\1/is', '', $attrs);

                return '<a href="'.$url.'" target="_blank" rel="noopener noreferrer"'.$attrs.'>';
            }
            // A <button>: open the link in a new tab (popups are allowed by the sandbox).
            $attrs = preg_replace('/\s\bonclick\s*=\s*(["\']).*?\1/is', '', $attrs);

            return '<button onclick="window.open(\''.$url.'\',\'_blank\',\'noopener\')"'.$attrs.'>';
        }, $html) ?? $html;

        // The design's own buttons that already point at a saved link (e.g. its Instagram address): on the
        // live site they go through the tracked ASTREA link, so the visit is counted like any other link.
        if ($preview) {
            return $html;
        }

        return preg_replace_callback('/<a\b([^>]*?)\bhref\s*=\s*(["\'])(.*?)\2([^>]*)>/is', function ($m) use ($links) {
            if (str_contains($m[0], 'data-astrea-link')) {
                return $m[0];
            }
            $link = $this->linkForHref($links, $m[3]);

            return $link ? '<a'.$m[1].'href="'.e(route('track.link', $link->id)).'"'.$m[4].'>' : $m[0];
        }, $html) ?? $html;
    }

    /** The saved link a design address points at (same address, ignoring a trailing slash and http/https), or null. */
    private function linkForHref(\Illuminate\Support\Collection $links, string $href): ?\App\Models\PageLink
    {
        $norm = fn (string $u) => rtrim(preg_replace('~^https?://(www\.)?~i', '', strtolower(trim(html_entity_decode($u, ENT_QUOTES | ENT_HTML5)))), '/');
        $want = $norm($href);

        return $want === '' || ! preg_match('~^https?://~i', trim($href)) ? null : $links->first(fn ($l) => $norm((string) $l->url) === $want);
    }

    /** Visible links that no data-astrea-link button in the design opens (same matching as bindLinks). */
    private function unboundLinks(string $html, PageVersion $version, array $settings): \Illuminate\Support\Collection
    {
        $links = $version->links->where('is_visible', true)->sortBy('sort')->values();
        if ($links->isEmpty()) {
            return $links;
        }
        $bindings = (array) ($settings['bindings'] ?? []);
        preg_match_all('/<(?:a|button)\b[^>]*\bdata-astrea-link\s*=\s*(["\'])([a-z0-9_-]+)\1/i', $html, $m);
        $bound = [];
        foreach (array_unique(array_map('strtolower', $m[2])) as $name) {
            $target = $bindings[$name] ?? $name;
            $link = $links->firstWhere('type', $target) ?? $links->first(fn ($l) => 'link-'.$l->sort === $target);
            if ($link) {
                $bound[] = $link->id;
            }
        }

        preg_match_all('/<a\b[^>]*?\bhref\s*=\s*(["\'])(.*?)\1/is', $html, $h);
        foreach ($h[2] as $href) {
            if ($link = $this->linkForHref($links, $href)) {
                $bound[] = $link->id;
            }
        }

        return $links->reject(fn ($l) => in_array($l->id, $bound, true))->values();
    }

    /** Offset just inside the first element marked data-astrea-slot="<name>", or null. */
    private function slotOffset(string $html, string $name): ?int
    {
        if (preg_match('/<[a-z][\w:-]*\b[^>]*\bdata-astrea-slot\s*=\s*(["\'])'.preg_quote($name, '/').'\1[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE)) {
            return $m[0][1] + strlen($m[0][0]);
        }

        return null;
    }

    private function positionOffset(string $html, string $position): int
    {
        $after = fn (string $re, int $nth = 1) => preg_match_all($re, $html, $m, PREG_OFFSET_CAPTURE) >= $nth ? $m[0][$nth - 1][1] + strlen($m[0][$nth - 1][0]) : null;
        $before = fn (string $re) => preg_match($re, $html, $m, PREG_OFFSET_CAPTURE) ? $m[0][1] : null;
        $bodyStart = $after('/<body\b[^>]*>/i') ?? 0;
        $bodyEnd = $before('/<\/body\s*>/i') ?? strlen($html);

        return match ($position) {
            'top' => $after('/<\/header\s*>/i') ?? $after('/<\/section\s*>/i') ?? $bodyStart,
            'middle' => $before('/<[a-z][\w:-]*\b[^>]*\bdata-astrea-link\s*=\s*(["\'])menu\1[^>]*>/i')
                ?? $after('/<\/section\s*>/i', 2) ?? $after('/<\/section\s*>/i') ?? $before('/<footer\b/i') ?? $bodyEnd,
            default => $before('/<footer\b/i') ?? $bodyEnd,
        };
    }

    private function addAssets(string $html, array $colors): string
    {
        $vars = [];
        foreach (['background' => '--bg', 'text' => '--fg', 'accent' => '--ac'] as $key => $var) {
            if (preg_match('/^#[0-9a-f]{6}$/i', (string) ($colors[$key] ?? ''))) {
                $vars[] = $var.':'.$colors[$key];
            }
        }
        $tags = '<link rel="stylesheet" href="'.e(Vite::asset('resources/css/widgets.css')).'" data-astrea>'
            .($vars ? '<style data-astrea>.astrea-w{'.implode(';', $vars).'}</style>' : '');
        $script = '<script src="'.e(Vite::asset('resources/js/page.js')).'" defer data-astrea></script>';

        $html = preg_match('/<\/head\s*>/i', $html) ? preg_replace('/<\/head\s*>/i', $tags.'$0', $html, 1) : $tags.$html;

        return preg_match('/<\/body\s*>/i', $html) ? preg_replace('/<\/body\s*>/i', $script.'$0', $html, 1) : $html.$script;
    }
}
