<?php

namespace App\Services\Marketing;

use App\Models\Business;
use App\Models\Campaign;
use App\Models\CampaignItem;
use App\Models\Event;
use App\Models\Offer;
use App\Models\Theme;
use App\Services\EntitlementService;
use App\Services\PageService;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Builds what the public page shows *right now*: the page's own published settings (never modified here)
 * plus overlays — live offers, the live event banner and the live campaign's theme.
 *
 * Rules (all enforced on the server, per request):
 * - A bundle feature that is not active for the business contributes nothing.
 * - An offer/event that belongs to a campaign is shown only while one of its campaigns is live.
 *   Pausing or cancelling a campaign therefore removes only that campaign's own items and theme.
 * - Theme precedence: page theme → live event's theme → live campaign's theme.
 */
class PageComposer
{
    /** @var array<string, ?Theme> */
    private array $themes = [];

    public function __construct(private EntitlementService $entitlements, private TenantContext $tenant)
    {
    }

    /**
     * @param  Campaign|null  $preview  shown as if live (owner preview), evaluated at its start if that is later than now
     * @return array{look: array, offers: Collection, event: ?Event, campaign: ?Campaign}
     */
    public function compose(Business $business, array $settings, ?Campaign $preview = null, ?CarbonInterface $at = null): array
    {
        $at ??= now();
        if ($preview && $preview->starts_at > $at) {
            $at = $preview->starts_at->copy();
        }

        return $this->tenant->forBusiness($business->id, function () use ($business, $settings, $preview, $at) {
            $on = fn (string $f) => $this->entitlements->isEnabled($business, $f);
            $themesOn = $on('themes');

            // Live campaigns (plus the one being previewed).
            $live = $on('campaigns')
                ? Campaign::with('items', 'theme')->where('status', 'active')->where('starts_at', '<=', $at)->where('ends_at', '>', $at)->orderBy('starts_at')->get()
                : collect();
            if ($preview && ! $live->contains('id', $preview->id)) {
                $live->push($preview->loadMissing('items', 'theme'));
            }
            $liveIds = ['offer' => [], 'event' => []];
            foreach ($live as $c) {
                foreach (['offer', 'event'] as $t) {
                    $liveIds[$t] = array_merge($liveIds[$t], $c->itemIds($t));
                }
            }
            // Items that belong to any campaign are campaign-controlled.
            $controlled = fn (string $t) => CampaignItem::where('item_type', $t)->pluck('item_id')->map(fn ($id) => (int) $id)->all();

            $offers = collect();
            if ($on('offers')) {
                $ctl = $controlled('offer');
                $offers = Offer::with('media')->where('is_active', true)
                    ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $at))
                    ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $at))
                    ->orderBy('sort')->orderBy('id')->get()
                    ->filter(fn (Offer $o) => ! in_array($o->id, $ctl, true) || in_array($o->id, $liveIds['offer'], true))
                    ->sortBy(fn (Offer $o) => in_array($o->id, $liveIds['offer'], true) ? 0 : 1, SORT_REGULAR)
                    ->values();
            }

            $event = null;
            if ($on('events')) {
                $ctl = $controlled('event');
                // Inside its period; a weekly event (Happy Hour) must also be inside today's window.
                $event = Event::with(['items.offer', 'items.menuItem', 'theme'])->where('status', 'active')->where('starts_at', '<=', $at)->where('ends_at', '>', $at)
                    ->orderBy('ends_at')->get()
                    ->filter(fn (Event $e) => ! in_array($e->id, $ctl, true) || in_array($e->id, $liveIds['event'], true))
                    ->map(function (Event $e) use ($business, $at) {
                        $window = $e->windowAt($business->timezone, $at);
                        $e->liveEndsAt = $window[1] ?? null;

                        return $e;
                    })
                    ->filter(fn (Event $e) => $e->liveEndsAt !== null)
                    ->sortBy(fn (Event $e) => $e->liveEndsAt->getTimestamp())
                    ->first();
            }

            $campaign = $live->first(fn (Campaign $c) => $c->theme_id) ?? $live->first();

            return [
                'look' => $this->look($settings, $themesOn, $event, $campaign),
                'offers' => $offers,
                'event' => $event,
                'campaign' => $campaign,
            ];
        });
    }

    /** Colours, font and link style after overlays. The page's own colours stay the base. */
    public function look(array $settings, bool $themesOn, ?Event $event = null, ?Campaign $campaign = null): array
    {
        $base = $themesOn && ! empty($settings['theme']) ? $this->theme($settings['theme']) : null;
        $base ??= $this->theme('astrea-base');
        $look = [
            'colors' => ($settings['colors'] ?? []) + PageService::DEFAULT_COLORS,
            'font' => $base?->tokens['font'] ?? 'sans',
            'links' => $base?->tokens['links'] ?? 'card',
            'theme' => $base?->key,
            'overlay' => null,
        ];

        if ($themesOn) {
            foreach ([$event?->theme, $campaign?->theme] as $t) {
                if ($t && $t->is_active) {
                    $look = [
                        'colors' => ($t->tokens['colors'] ?? []) + $look['colors'],
                        'font' => $t->tokens['font'] ?? $look['font'],
                        'links' => $t->tokens['links'] ?? $look['links'],
                        'theme' => $t->key,
                        'overlay' => $t->key,
                    ];
                }
            }
        }

        return $look;
    }

    private function theme(string $key): ?Theme
    {
        return $this->themes[$key] ??= Theme::where('key', $key)->where('is_active', true)->first();
    }
}
