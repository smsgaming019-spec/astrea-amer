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
        'event' => ['feature' => 'events', 'position' => 'top', 'group' => 'marketing', 'configure' => 'dashboard.marketing.events', 'permission' => 'offers.manage'],
        'offers' => ['feature' => 'offers', 'position' => 'middle', 'group' => 'marketing', 'configure' => 'dashboard.marketing.offers', 'permission' => 'offers.manage'],
        'poll' => ['feature' => 'polls', 'position' => 'bottom', 'group' => 'marketing', 'configure' => 'dashboard.marketing.polls', 'permission' => 'offers.manage'],
        'review' => ['feature' => 'google_review', 'position' => 'bottom', 'group' => 'presence', 'configure' => 'dashboard.engagement.reviews', 'permission' => 'page.edit'],
        'survey' => ['feature' => 'survey', 'position' => 'bottom', 'group' => 'marketing', 'configure' => 'dashboard.engagement.survey', 'permission' => 'survey.view'],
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
        return array_map(fn ($w) => ['on' => false, 'position' => $w['position']], self::ALL);
    }

    /**
     * The saved state of one draft/version. Pages made before the editor have no "widgets" key:
     * they keep showing everything their plan allows, exactly as before (nothing changes for live sites).
     */
    public static function state(array $settings): array
    {
        $saved = $settings['widgets'] ?? null;
        $state = [];
        foreach (self::ALL as $key => $w) {
            $row = is_array($saved) ? ($saved[$key] ?? null) : null;
            $state[$key] = [
                'on' => is_array($saved) ? (bool) ($row['on'] ?? false) : true,
                'position' => in_array($row['position'] ?? null, self::POSITIONS, true) ? $row['position'] : $w['position'],
            ];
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
        if (in_array('review', $keys, true) && in_array('survey', $keys, true)) {
            $keys = array_values(array_diff($keys, ['survey']));
            $keys[array_search('review', $keys, true)] = 'feedback';
        }

        return $keys;
    }
}
