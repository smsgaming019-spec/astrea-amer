<?php

namespace Database\Seeders;

use App\Models\Theme;
use Illuminate\Database\Seeder;

/**
 * The single base theme every business page uses in Phase 3. More ready-made themes come with
 * the "Themes" feature of the Marketing bundle (Phase 5).
 */
class ThemeSeeder extends Seeder
{
    public function run(): void
    {
        $theme = Theme::firstOrNew(['key' => 'astrea-base']);
        $theme->forceFill([
            'name_en' => 'ASTREA Base',
            'name_ar' => 'ASTREA الأساسي',
            'is_system' => true,
            'tokens' => ['colors' => ['background' => '#ffffff', 'text' => '#0a0a0a', 'accent' => '#d6001c'], 'radius' => 0],
            'adjustable' => ['colors.background', 'colors.text', 'colors.accent', 'background_image', 'logo'],
            'is_active' => true,
        ])->save();
    }
}
