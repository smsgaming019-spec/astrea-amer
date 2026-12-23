<?php

namespace App\Support;

use App\Models\Business;

/**
 * How the loyalty card of one business looks (owner decision 2026-12-23). The standard card is black and gold with
 * tick boxes; the Super Admin changes colours, symbol, logo and texts per business, or uploads a card in HTML/ZIP.
 */
class CardDesign
{
    /** Ready colour sets: background, text, frame and name, stamp, symbol on the stamp. The first one is the standard. */
    public const PRESETS = [
        'noir' => ['background' => '#141213', 'text' => '#ffffff', 'accent' => '#dcb676', 'stamp' => '#c39956', 'mark' => '#1a1510'],
        'emerald' => ['background' => '#143c2d', 'text' => '#eee7d3', 'accent' => '#dcc27c', 'stamp' => '#d63c20', 'mark' => '#ffffff'],
        'ocean' => ['background' => '#0f2a5c', 'text' => '#ffffff', 'accent' => '#ffffff', 'stamp' => '#42b4ea', 'mark' => '#0a1d42'],
        'rose' => ['background' => '#f3d9d6', 'text' => '#4a1426', 'accent' => '#7d1f3b', 'stamp' => '#7d1f3b', 'mark' => '#fbeeec'],
        'ruby' => ['background' => '#6b1a1f', 'text' => '#fff3e2', 'accent' => '#f2c46d', 'stamp' => '#f2c46d', 'mark' => '#5a1318'],
        'ivory' => ['background' => '#fbfaf7', 'text' => '#231f20', 'accent' => '#8a6a32', 'stamp' => '#231f20', 'mark' => '#e0bd80'],
    ];

    public const SHAPES = ['square', 'round'];

    /** site: the logo of the website; own: a logo only for the card; none: the name only. */
    public const LOGOS = ['site', 'own', 'none'];

    /** Symbols inside a 24 × 24 box. */
    public const ICONS = [
        'tick' => '<path d="M4.5 13l5 5L19.5 6.5" stroke-width="2.6"/>',
        'cup' => '<path d="M5 9h12v5.5a4.5 4.5 0 0 1-4.5 4.5h-3A4.5 4.5 0 0 1 5 14.5zM17 10.5h1.5a2.2 2.2 0 0 1 0 5H17M9 3v2.5M13 3v2.5"/>',
        'fork' => '<path d="M7 3v18M4.5 3v4.5a2.5 2.5 0 0 0 5 0V3M17 21V3c-2.5 1-3.5 4-3.5 6.5S15 13 17 13"/>',
        'scissors' => '<circle cx="6" cy="6.5" r="2.7"/><circle cx="6" cy="17.5" r="2.7"/><path d="M8.3 8L20 17M8.3 16L20 7"/>',
        'flower' => '<circle cx="12" cy="12" r="2.2"/><path d="M12 9.8C9 7 10 3.5 12 3.5S15 7 12 9.8zM12 14.2c3 2.8 2 6.3 0 6.3s-3-3.5 0-6.3zM9.8 12C7 15 3.5 14 3.5 12S7 9 9.8 12zM14.2 12c2.8-3 6.3-2 6.3 0s-3.5 3-6.3 0z"/>',
        'car' => '<path d="M3.5 16.5v-4l2-1.2L7.5 7h9l2 4.3 2 1.2v4zM5.5 11.3h13M6 16.5v2M18 16.5v2M7 14h1.5M15.5 14H17"/>',
        'bed' => '<path d="M3.5 6v13M3.5 16h17M20.5 19v-5a3 3 0 0 0-3-3H10v5"/><circle cx="6.8" cy="12.5" r="1.7"/>',
        'bag' => '<path d="M5.5 8.5h13l1 11.5h-15zM8.8 11V7a3.2 3.2 0 0 1 6.4 0v4"/>',
        'heart' => '<path d="M12 20S4 15.2 4 9.5A4.3 4.3 0 0 1 12 7.3a4.3 4.3 0 0 1 8 2.2C20 15.2 12 20 12 20z"/>',
        'star' => '<path d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.9L12 16.9l-5.2 2.8 1-5.9L3.5 9.7l5.9-.8z"/>',
    ];

    public const DEFAULTS = ['mode' => 'ready', 'icon' => 'tick', 'shape' => 'square', 'frame' => true, 'logo_mode' => 'site', 'logo' => null, 'title' => null, 'subtitle' => null, 'custom' => null];

    /** @return array<string, mixed> the complete design, gaps filled with the standard card */
    public static function of(?array $saved): array
    {
        $d = array_intersect_key($saved ?? [], self::DEFAULTS + ['colors' => 1]) + self::DEFAULTS;
        $d['colors'] = array_intersect_key($d['colors'] ?? [], self::PRESETS['noir']) + self::PRESETS['noir'];
        if (! $d['custom']) {
            $d['mode'] = 'ready';
        }

        return $d;
    }

    /** The logo image to show, or null when the card shows the name only. */
    public static function logo(array $design, ?string $siteLogo): ?string
    {
        return match ($design['logo_mode']) { 'own' => $design['logo'], 'site' => $siteLogo, default => null };
    }

    public static function title(array $design, Business $business): string
    {
        return $design['title'] ?: $business->label;
    }

    public static function svg(string $icon): string
    {
        return '<svg viewBox="0 0 24 24" aria-hidden="true">'.(self::ICONS[$icon] ?? self::ICONS['tick']).'</svg>';
    }

    /** The colours as CSS variables. Values are checked hex colours. */
    public static function style(array $design): string
    {
        return collect($design['colors'])->map(fn ($v, $k) => "--lc-{$k}:{$v}")->implode(';');
    }
}
