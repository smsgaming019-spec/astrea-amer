<?php

namespace App\Support;

/**
 * ASTREA features that appear ON the business website ("widgets"), and where.
 *
 * The owner switches each one on or off per website and picks its position. The choice is part of the
 * draft, so the live site changes only on Publish. Turning a widget off never deletes its content
 * (offers, events, survey questions… stay in their own tables).
 *
 * A widget shows only when ALL of these hold: the plan includes its feature (server-side entitlement),
 * the website switch is on, and it has something to show (except in the editor preview, which shows an
 * editor-only placeholder so the owner sees where it will go).
 *
 * Positions: "top" (below the top/hero section), "middle" (after the buttons, before the menu area),
 * "bottom" (above the footer). An uploaded design can also name exact places with
 * data-astrea-slot="<widget key>"; when that slot exists it wins over the position.
 */
final class Widgets
{
    public const POSITIONS = ['top', 'middle', 'bottom'];

    /** key => feature it needs, default position, tool screen and the staff permission for that screen. */
    public const ALL = [
        // legacy false: websites saved before the editor existed do not suddenly get this block.
        'loyalty' => ['feature' => 'loyalty_card', 'position' => 'top', 'group' => 'loyalty', 'configure' => 'dashboard.loyalty.index', 'permission' => 'customers.view', 'legacy' => false],
        'event' => ['feature' => 'events', 'position' => 'top', 'group' => 'marketing', 'configure' => 'dashboard.marketing.events', 'permission' => 'offers.manage'],
        'offers' => ['feature' => 'offers', 'position' => 'middle', 'group' => 'marketing', 'configure' => 'dashboard.marketing.offers', 'permission' => 'offers.manage'],
        'menu' => ['feature' => 'menu', 'position' => 'middle', 'group' => 'presence', 'configure' => 'dashboard.website.menu.index', 'permission' => 'page.edit'],
        'poll' => ['feature' => 'polls', 'position' => 'bottom', 'group' => 'marketing', 'configure' => 'dashboard.marketing.polls', 'permission' => 'offers.manage'],
        'review' => ['feature' => 'google_review', 'position' => 'bottom', 'group' => 'presence', 'configure' => 'dashboard.engagement.reviews', 'permission' => 'page.edit'],
        'survey' => ['feature' => 'survey', 'position' => 'bottom', 'group' => 'marketing', 'configure' => 'dashboard.engagement.survey', 'permission' => 'survey.view'],
        'hours' => ['feature' => 'public_page', 'position' => 'bottom', 'group' => 'presence', 'configure' => null, 'permission' => 'page.edit'],
        'draw' => ['feature' => 'monthly_draw', 'position' => 'bottom', 'group' => 'loyalty', 'configure' => 'dashboard.engagement.draw', 'permission' => 'draw.manage'],
    ];

    /** Tools that have no block on the website but belong to a plan group (shown in Step 3 as tools). */
    public const TOOLS = [
        'presence' => ['themes'],
        'marketing' => ['campaigns', 'analytics'],
        'loyalty' => ['loyalty_card', 'spin_wheel', 'scratch_win'],
    ];

    /** Every widget off, at its default position: how a NEW website starts. */
    public static function allOff(): array
    {
        $i = 0;

        return array_map(function ($w) use (&$i) {
            return ['on' => false, 'position' => $w['position'], 'order' => $i++];
        }, self::ALL);
    }

    /**
     * The saved state of one draft/version. Pages made before the editor have no "widgets" key:
     * they keep showing everything their plan allows, exactly as before (nothing changes for live sites).
     */
    public static function state(array $settings): array
    {
        $saved = $settings['widgets'] ?? null;
        $state = [];
        $i = 0;
        foreach (self::ALL as $key => $w) {
            $row = is_array($saved) ? ($saved[$key] ?? null) : null;
            $state[$key] = [
                'on' => is_array($saved) ? (bool) ($row['on'] ?? false) : ($w['legacy'] ?? true),
                'position' => in_array($row['position'] ?? null, self::POSITIONS, true) ? $row['position'] : $w['position'],
                'order' => is_numeric($row['order'] ?? null) ? (int) $row['order'] : $i,
            ];
            $i++;
        }

        return $state;
    }

    /**
     * Switched-on blocks the plan includes, from the top of the website to the bottom.
     *
     * @param  list<string>|null  $allowed  widget keys the plan includes (null = all)
     * @return list<string>
     */
    public static function sequence(array $state, ?array $allowed = null): array
    {
        $keys = array_keys(array_filter($state, fn ($s, $k) => $s['on'] && ($allowed === null || in_array($k, $allowed, true)), ARRAY_FILTER_USE_BOTH));
        $place = array_flip(self::POSITIONS);
        usort($keys, fn ($a, $b) => [$place[$state[$a]['position']], $state[$a]['order']] <=> [$place[$state[$b]['position']], $state[$b]['order']]);

        return $keys;
    }

    /** Move a block one place up (-1) or down (1). Passing a block of another position joins that position. */
    public static function move(array $state, string $key, int $direction, ?array $allowed = null): array
    {
        $keys = self::sequence($state, $allowed);
        $i = array_search($key, $keys, true);
        $j = $i === false ? null : $i + $direction;
        if ($j === null || ! isset($keys[$j])) {
            return $state;
        }
        $state[$key]['position'] = $state[$keys[$j]]['position'];
        [$keys[$i], $keys[$j]] = [$keys[$j], $keys[$i]];
        foreach ($keys as $n => $k) {
            $state[$k]['order'] = $n;
        }

        return $state;
    }

    /**
     * Render plan for one position: widget keys in a fixed order. The Google review card and the
     * feedback form share one "Feedback" block when they sit in the same position.
     *
     * @param  array<string, bool>  $visible  key => shows (on + entitled + has content, or preview)
     * @return list<string>
     */
    public static function at(string $position, array $state, array $visible): array
    {
        $keys = [];
        foreach (array_keys(self::ALL) as $key) {
            if (($visible[$key] ?? false) && $state[$key]['position'] === $position) {
                $keys[] = $key;
            }
        }
        usort($keys, fn ($a, $b) => ($state[$a]['order'] ?? 0) <=> ($state[$b]['order'] ?? 0));
        if (in_array('review', $keys, true) && in_array('survey', $keys, true)) {
            $keys = array_values(array_diff($keys, ['survey']));
            $keys[array_search('review', $keys, true)] = 'feedback';
        }

        return $keys;
    }
}
