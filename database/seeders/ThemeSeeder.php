<?php

namespace Database\Seeders;

use App\Models\Theme;
use Illuminate\Database\Seeder;

/**
 * Ready-made page themes. Each is a complete, deliberate look — colours, type and link style — not a
 * template. Owners pick one (Themes feature) and may adjust its colours within contrast limits.
 * Every pair passes WCAG AA: text 4.5:1, accent 3:1. Super Admin can edit these and add more.
 * Re-running keeps Super Admin edits to existing themes (only missing themes are created).
 */
class ThemeSeeder extends Seeder
{
    public const THEMES = [
        'astrea-base' => ['ASTREA Base', 'ASTREA الأساسي', ['background' => '#ffffff', 'text' => '#0a0a0a', 'accent' => '#d6001c'], 'sans', 'card'],
        'ink-gold' => ['Ink & Gold', 'الحبر والذهب', ['background' => '#231f20', 'text' => '#ffffff', 'accent' => '#c39956'], 'sans', 'card'],
        'ivory-editorial' => ['Ivory Editorial', 'العاجي التحريري', ['background' => '#f4efe6', 'text' => '#231f20', 'accent' => '#8a6a32'], 'serif', 'card'],
        'midnight' => ['Midnight', 'منتصف الليل', ['background' => '#0f1a2b', 'text' => '#f2f4f7', 'accent' => '#7cc4f5'], 'sans', 'outline'],
        'garden' => ['Garden', 'الحديقة', ['background' => '#f3f6f1', 'text' => '#1d3324', 'accent' => '#2f7d4f'], 'sans', 'block'],
        'happy-hour' => ['Happy Hour', 'ساعة السعادة', ['background' => '#fff4e6', 'text' => '#3a1f0b', 'accent' => '#c2410c'], 'sans', 'block'],
        'festive' => ['Festive', 'الاحتفالي', ['background' => '#5b0f17', 'text' => '#fff7ec', 'accent' => '#e8b04b'], 'serif', 'outline'],
    ];

    public const FONTS = ['sans', 'serif'];

    public const LINK_STYLES = ['card', 'line', 'block', 'outline'];

    public function run(): void
    {
        foreach (self::THEMES as $key => [$en, $ar, $colors, $font, $links]) {
            $theme = Theme::firstOrNew(['key' => $key]);
            $tokens = $theme->exists ? ($theme->tokens ?? []) : [];
            $theme->forceFill([
                'name_en' => $theme->exists ? $theme->name_en : $en,
                'name_ar' => $theme->exists ? $theme->name_ar : $ar,
                'is_system' => true,
                'tokens' => $theme->exists
                    ? $tokens + ['font' => $font, 'links' => $links] // keep edits; add keys that older rows lack
                    : ['colors' => $colors, 'font' => $font, 'links' => $links, 'radius' => 0],
                'adjustable' => ['colors.background', 'colors.text', 'colors.accent', 'background_image', 'logo'],
                'is_active' => $theme->exists ? $theme->is_active : true,
            ])->save();
        }
    }
}
