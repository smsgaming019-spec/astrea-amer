<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\Feature;
use App\Models\Price;
use App\Support\PlanCatalog;
use Illuminate\Database\Seeder;

/**
 * The plan catalog (owner decision 2026-12-20): Essential ⊂ Growth ⊂ Premium. See App\Support\PlanCatalog.
 * A plan with no price at all gets the plan sheet prices (USD, monthly and 12 months = 12 × monthly).
 * After that only the Super Admin changes prices (ending one keeps it in history).
 */
class CatalogueSeeder extends Seeder
{
    /** Every feature: key => [en, ar, core]. */
    public const FEATURES = [
        'public_page' => ['Public business page', 'الصفحة العامة للنشاط', true],
        'themes' => ['Themes', 'السمات', false],
        'menu' => ['Digital menu', 'القائمة الرقمية', false],
        'google_review' => ['Google review link', 'رابط تقييم Google', false],
        'offers' => ['Offers slider', 'شريط العروض', false],
        'events' => ['Happy Hour and events', 'الساعة السعيدة والمناسبات', false],
        'campaigns' => ['Holiday and special-event campaigns', 'حملات الأعياد والمناسبات', false],
        'survey' => ['Feedback and suggestions', 'الملاحظات والاقتراحات', false],
        'polls' => ['Customer polls', 'استطلاعات العملاء', false],
        'analytics' => ['Views, clicks and votes', 'المشاهدات والنقرات والتصويت', false],
        'loyalty_card' => ['Loyalty Card', 'بطاقة الولاء', false],
        'spin_wheel' => ['Spinning Wheel', 'عجلة الحظ', false],
        'scratch_win' => ['Scratch and Win', 'اكشط واربح', false],
        'monthly_draw' => ['Monthly draw', 'السحب الشهري', false],
    ];

    public const PLAN_NAMES = [
        'essential' => ['Essential', 'الأساسية'],
        'growth' => ['Growth', 'النمو'],
        'premium' => ['Premium', 'المميزة'],
    ];

    public function run(): void
    {
        $sort = 0;
        foreach (self::FEATURES as $key => [$en, $ar, $core]) {
            Feature::updateOrCreate(['key' => $key], ['name_en' => $en, 'name_ar' => $ar, 'is_core' => $core, 'sort' => $sort++]);
        }

        foreach (PlanCatalog::PLANS as $key => $tier) {
            [$en, $ar] = self::PLAN_NAMES[$key];
            $bundle = Bundle::updateOrCreate(['key' => $key], ['name_en' => $en, 'name_ar' => $ar, 'tier' => $tier, 'sort' => $tier, 'is_active' => true]);
            $bundle->features()->sync(Feature::whereIn('key', PlanCatalog::featureKeys($key))->pluck('id'));

            if (! Price::where('bundle_id', $bundle->id)->exists()) {
                foreach (PlanCatalog::PERIODS as $period => $months) {
                    Price::create(['bundle_id' => $bundle->id, 'period' => $period, 'amount' => PlanCatalog::DEFAULT_PRICES[$key] * $months, 'currency' => 'USD', 'active_from' => now()->toDateString()]);
                }
            }
        }
    }
}
