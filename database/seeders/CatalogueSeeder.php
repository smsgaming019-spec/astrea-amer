<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\Feature;
use Illuminate\Database\Seeder;

/**
 * The real bundle catalogue from REQUIREMENTS.md. No prices are seeded: the Super Admin sets them.
 */
class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $core = [
            ['public_page', 'Public business page', 'الصفحة العامة للنشاط'],
        ];
        foreach ($core as $i => [$key, $en, $ar]) {
            Feature::updateOrCreate(['key' => $key], ['name_en' => $en, 'name_ar' => $ar, 'is_core' => true, 'sort' => $i]);
        }

        $bundles = [
            'loyalty' => ['Loyalty', 'الولاء', [
                ['loyalty_card', 'Loyalty Card', 'بطاقة الولاء'],
                ['spin_wheel', 'Spinning Wheel', 'عجلة الحظ'],
                ['scratch_win', 'Scratch and Win', 'اكشط واربح'],
            ]],
            'marketing' => ['Offers and Smart Marketing', 'العروض والتسويق الذكي', [
                ['offers', 'Offers slider', 'شريط العروض'],
                ['events', 'Events', 'المناسبات'],
                ['themes', 'Themes', 'السمات'],
                ['campaigns', 'Smart Campaigns', 'الحملات الذكية'],
            ]],
            'engagement' => ['Reviews and Engagement', 'التقييمات والتفاعل', [
                ['google_review', 'Google review link', 'رابط تقييم Google'],
                ['survey', 'Satisfaction survey', 'استبيان الرضا'],
                ['monthly_draw', 'Monthly draw', 'السحب الشهري'],
            ]],
        ];

        $sort = 0;
        foreach ($bundles as $key => [$en, $ar, $features]) {
            $bundle = Bundle::updateOrCreate(['key' => $key], ['name_en' => $en, 'name_ar' => $ar, 'sort' => $sort++, 'is_active' => true]);
            $ids = [];
            foreach ($features as $i => [$fkey, $fen, $far]) {
                $ids[] = Feature::updateOrCreate(['key' => $fkey], ['name_en' => $fen, 'name_ar' => $far, 'is_core' => false, 'sort' => $i])->id;
            }
            $bundle->features()->sync($ids);
        }
    }
}
