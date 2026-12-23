<?php

namespace App\Support;

use App\Models\Bundle;
use Illuminate\Support\Collection;

/**
 * The one plan catalog (owner decision 2026-12-20): Essential ⊂ Growth ⊂ Premium.
 * Used for pricing, comparison, approvals, editor access and public rendering. Plans are stored as
 * bundles with a tier; the older Loyalty / Marketing / Engagement bundles stay only for history.
 * Benefit text lives in lang/{en,ar}/plans.php under "b.<n>". Nothing here is a price: prices are
 * in the prices table, set by the Super Admin.
 */
final class PlanCatalog
{
    /** key => tier. A higher tier includes everything of the lower tiers. */
    public const PLANS = ['essential' => 1, 'growth' => 2, 'premium' => 3];

    public const GROUPS = ['presence' => 1, 'marketing' => 2, 'loyalty' => 3];

    /**
     * The benefits in display order: [number, group]. The group decides the minimum tier.
     * 19 = monthly draw, added to Premium (owner decision 2026-12-20).
     */
    public const BENEFITS = [
        [1, 'presence'], [2, 'presence'], [3, 'presence'], [4, 'presence'], [5, 'presence'],
        [6, 'marketing'], [7, 'marketing'], [8, 'marketing'], [9, 'marketing'], [10, 'marketing'], [11, 'marketing'], [12, 'marketing'],
        [13, 'loyalty'], [14, 'loyalty'], [15, 'loyalty'], [16, 'loyalty'], [17, 'loyalty'], [18, 'loyalty'], [19, 'loyalty'],
    ];

    /** Switchable features each plan adds (cumulative). The public page itself is core (always on). */
    public const FEATURES = [
        'essential' => ['themes', 'menu', 'google_review'],
        'growth' => ['offers', 'events', 'campaigns', 'survey', 'polls', 'analytics'],
        'premium' => ['loyalty_card', 'spin_wheel', 'scratch_win', 'monthly_draw'],
    ];

    /** Starting prices in USD (the plan sheet). The 12-month price is 12 × monthly, no discount. */
    public const DEFAULT_PRICES = ['essential' => 10, 'growth' => 15, 'premium' => 25];

    public const PERIODS = ['monthly' => 1, 'yearly' => 12];

    public static function tier(string $planKey): int
    {
        return self::PLANS[$planKey] ?? 0;
    }

    /** @return list<string> */
    public static function featureKeys(string $planKey): array
    {
        $tier = self::tier($planKey);

        return array_merge(...array_values(array_filter(self::FEATURES, fn ($k) => self::tier($k) <= $tier, ARRAY_FILTER_USE_KEY)));
    }

    /** The lowest plan that includes a feature, or null. */
    public static function minimumPlanFor(string $featureKey): ?string
    {
        foreach (self::FEATURES as $plan => $keys) {
            if (in_array($featureKey, $keys, true)) {
                return $plan;
            }
        }

        return null;
    }

    public static function groupTier(string $group): int
    {
        return self::GROUPS[$group];
    }

    /** @return Collection<int, array{n: int, group: string, tier: int, text: string}> */
    public static function benefits(?string $planKey = null): Collection
    {
        $max = $planKey ? self::tier($planKey) : PHP_INT_MAX;

        return collect(self::BENEFITS)
            ->map(fn ($b) => ['n' => $b[0], 'group' => $b[1], 'tier' => self::groupTier($b[1]), 'text' => __('plans.b.'.$b[0])])
            ->filter(fn ($b) => $b['tier'] <= $max)->values();
    }

    public static function benefitCount(string $planKey): int
    {
        return self::benefits($planKey)->count();
    }

    /** Active plans in tier order. @return Collection<int, Bundle> */
    public static function plans(): Collection
    {
        return Bundle::whereNotNull('tier')->where('is_active', true)->orderBy('tier')->get();
    }
}
