<?php

namespace App\Services\Website;

use App\Models\Business;
use App\Models\Campaign;
use App\Services\Engagement\EngagementService;
use App\Services\EntitlementService;
use App\Services\Marketing\PageComposer;
use App\Support\Widgets;

/**
 * One place that decides what the ASTREA feature blocks on a website show. Used by the built-in page,
 * by uploaded designs (WidgetInjector) and by the editor preview, so all three follow the same rules.
 */
class SiteRenderer
{
    public function __construct(
        private PageComposer $composer,
        private EngagementService $engagement,
        private EntitlementService $entitlements,
        private \App\Services\Marketing\PollService $polls,
        private MenuService $menus,
    ) {
    }

    /**
     * @return array{look: array, offers: \Illuminate\Support\Collection, event: mixed, eng: array, state: array, visible: array<string,bool>, empty: array<string,bool>, entitled: array<string,bool>}
     */
    public function widgets(Business $business, array $settings, bool $preview, ?Campaign $previewCampaign = null): array
    {
        $composed = $this->composer->compose($business, $settings, $previewCampaign);
        $eng = $this->engagement->publicCards($business);
        $state = Widgets::state($settings);
        $poll = $this->polls->current($business);

        $menu = $state['menu']['on'] && $this->entitlements->isEnabled($business, 'menu')
            ? $this->menus->visible($business, $composed['offers'] ?? collect(), $composed['event'] ?? null) : collect();
        $hours = \App\Support\OpeningHours::of($business);

        $has = [
            'loyalty' => true,
            'menu' => $menu->isNotEmpty(),
            'hours' => $hours !== [],
            'event' => (bool) ($composed['event'] ?? null),
            'offers' => ($composed['offers'] ?? collect())->isNotEmpty(),
            'review' => (bool) $eng['review'],
            'survey' => (bool) $eng['survey'],
            'draw' => (bool) $eng['draw'],
            'poll' => (bool) $poll,
        ];

        $entitled = $visible = $empty = [];
        foreach (Widgets::ALL as $key => $w) {
            $entitled[$key] = $this->entitlements->isEnabled($business, $w['feature']);
            $on = $state[$key]['on'] && $entitled[$key];
            // Visitors see a block only when it has content. The editor preview also shows an empty block
            // (as an editor-only placeholder) so the owner sees where it will appear.
            $visible[$key] = $on && ($has[$key] || $preview);
            $empty[$key] = $on && ! $has[$key];
        }

        return [
            'look' => $composed['look'],
            'offers' => $composed['offers'] ?? collect(),
            'event' => $composed['event'] ?? null,
            'eng' => $eng,
            'poll' => $poll,
            'menu' => $menu,
            'hours' => $hours,
            'state' => $state,
            'visible' => $visible,
            'empty' => $empty,
            'entitled' => $entitled,
        ];
    }
}
