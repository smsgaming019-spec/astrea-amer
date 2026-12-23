<?php

namespace App\Services\Marketing;

use App\Models\Business;
use App\Models\Campaign;
use App\Models\CampaignItem;
use App\Models\Event;
use App\Models\EventOffer;
use App\Models\Offer;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bundle Two writes: offers, events, campaigns. Each change runs in a transaction inside the business's
 * tenant context and is written to the audit log. Coupons are not part of this (not approved).
 */
class MarketingService
{
    public const INPUT_FORMAT = 'Y-m-d\TH:i';

    public function __construct(private AuditLogger $audit, private TenantContext $tenant)
    {
    }

    /** Owner input (business timezone, "2026-12-24T18:00") → UTC. */
    public static function fromLocal(?string $value, string $tz): ?Carbon
    {
        return filled($value) ? Carbon::createFromFormat(self::INPUT_FORMAT, $value, $tz)->utc() : null;
    }

    public static function toLocal(?\DateTimeInterface $value, string $tz): ?string
    {
        return $value ? Carbon::instance($value)->setTimezone($tz)->format(self::INPUT_FORMAT) : null;
    }

    /** A menu product of this business, or null (the tenant scope hides everyone else's). */
    private function menuItemId(mixed $id): ?int
    {
        return $id ? \App\Models\MenuItem::whereKey((int) $id)->value('id') : null;
    }

    /* ───────────── Offers ───────────── */

    public function saveOffer(Business $business, ?Offer $offer, array $data, User $actor): Offer
    {
        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $offer, $data, $actor) {
            $offer ??= new Offer;
            if (! $offer->exists && Offer::count() >= Offer::MAX) {
                throw ValidationException::withMessages(['name_en' => __('marketing.offer_limit', ['max' => Offer::MAX])]);
            }
            $before = $offer->exists ? $offer->only(['name_en', 'name_ar', 'old_price', 'new_price', 'starts_at', 'ends_at', 'is_active', 'media_id']) : [];
            $offer->forceFill([
                'business_id' => $business->id,
                'name_en' => $data['name_en'] ?? null,
                'name_ar' => $data['name_ar'] ?? null,
                'description_en' => $data['description_en'] ?? null,
                'description_ar' => $data['description_ar'] ?? null,
                'old_price' => $data['old_price'] ?? null,
                'new_price' => $data['new_price'] ?? null,
                'link_url' => $data['link_url'] ?? null,
                'menu_item_id' => $this->menuItemId($data['menu_item_id'] ?? null),
                'currency' => $business->currency,
                'starts_at' => self::fromLocal($data['starts_at'] ?? null, $business->timezone),
                'ends_at' => self::fromLocal($data['ends_at'] ?? null, $business->timezone),
                'is_active' => (bool) ($data['is_active'] ?? false),
                // Order is set with the up/down buttons; a new offer goes to the end.
                'sort' => isset($data['sort']) ? (int) $data['sort'] : ($offer->exists ? $offer->sort : Offer::count()),
            ]);
            if (array_key_exists('media_id', $data)) {
                $offer->media_id = $data['media_id'];
            }
            if ($offer->is_active && ! $offer->published_at) {
                $offer->published_at = now(); // first time it is shown: no longer a draft
            }
            $offer->save();
            $this->audit->log($before ? 'offer.updated' : 'offer.created', $offer, $before, $offer->only(array_keys($before ?: ['name_en' => 1, 'new_price' => 1, 'starts_at' => 1, 'ends_at' => 1, 'is_active' => 1])), $actor, $business->id);

            return $offer;
        }));
    }

    /** Publish (first time), pause or resume an offer without opening its form. */
    public function offerAction(Business $business, Offer $offer, string $action, User $actor): Offer
    {
        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $offer, $action, $actor) {
            $offer = Offer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            $before = $offer->state();
            $offer->is_active = $action !== 'pause';
            if ($offer->is_active && ! $offer->published_at) {
                $offer->published_at = now();
            }
            $offer->save();
            $this->audit->log('offer.'.$action, $offer, ['state' => $before], ['state' => $offer->state()], $actor, $business->id);

            return $offer;
        }));
    }

    /** Move an offer one place up (-1) or down (1) in the slider. Orders are renumbered 0…n. */
    public function moveOffer(Business $business, Offer $offer, int $direction, User $actor): void
    {
        $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $offer, $direction, $actor) {
            $ids = Offer::orderBy('sort')->orderBy('id')->lockForUpdate()->pluck('id')->all();
            $i = array_search($offer->id, $ids, true);
            $j = $i === false ? false : $i + ($direction < 0 ? -1 : 1);
            if ($j === false || ! isset($ids[$j])) {
                return;
            }
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $sort => $id) {
                Offer::whereKey($id)->update(['sort' => $sort]);
            }
            $this->audit->log('offer.reordered', $offer, ['position' => $i + 1], ['position' => $j + 1], $actor, $business->id);
        }));
    }

    public function deleteOffer(Business $business, Offer $offer, User $actor): void
    {
        $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $offer, $actor) {
            CampaignItem::where('item_type', 'offer')->where('item_id', $offer->id)->delete();
            $this->audit->log('offer.deleted', $offer, $offer->only(['name_en', 'name_ar', 'new_price']), [], $actor, $business->id);
            $offer->delete();
        }));
    }

    /* ───────────── Events ───────────── */

    public function saveEvent(Business $business, ?Event $event, array $data, array $items, User $actor): Event
    {
        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $event, $data, $items, $actor) {
            $event ??= new Event;
            $before = $event->exists ? $event->only(['name_en', 'type', 'starts_at', 'ends_at', 'theme_id', 'status']) : [];
            $offerIds = Offer::pluck('id')->all();
            $event->forceFill([
                'business_id' => $business->id,
                'name_en' => $data['name_en'] ?? null,
                'name_ar' => $data['name_ar'] ?? null,
                'type' => $data['type'],
                'starts_at' => self::fromLocal($data['starts_at'], $business->timezone),
                'ends_at' => self::fromLocal($data['ends_at'], $business->timezone),
                'theme_id' => $data['theme_id'] ?? null,
                'banner_en' => $data['banner_en'] ?? null,
                'banner_ar' => $data['banner_ar'] ?? null,
                'status' => ($data['is_active'] ?? false) ? 'active' : 'paused',
                // Repeat: weekdays (daily = all seven) or days of the month, never both. Switching it off clears it.
                'repeat_month_days' => ($data['repeat'] ?? false) && ! empty($data['repeat_month_days']) ? implode(',', array_unique(array_map('intval', $data['repeat_month_days']))) : null,
                'repeat_days' => ($data['repeat'] ?? false) && empty($data['repeat_month_days']) ? implode(',', array_unique(array_map('intval', $data['repeat_days'] ?? []))) : null,
                'daily_start' => ($data['repeat'] ?? false) ? $data['daily_start'] : null,
                'daily_end' => ($data['repeat'] ?? false) ? $data['daily_end'] : null,
            ])->save();

            EventOffer::where('event_id', $event->id)->delete();
            foreach (array_values($items) as $i => $row) {
                $offerId = isset($row['offer_id']) && in_array((int) $row['offer_id'], $offerIds, true) ? (int) $row['offer_id'] : null;
                $line = new EventOffer;
                $line->forceFill([
                    'business_id' => $business->id, 'event_id' => $event->id, 'kind' => $row['kind'], 'offer_id' => $offerId,
                    'menu_item_id' => $this->menuItemId($row['menu_item_id'] ?? null),
                    'value' => $row['value'] ?? null, 'description_en' => $row['description_en'] ?? null, 'description_ar' => $row['description_ar'] ?? null, 'sort' => $i,
                ])->save();
            }
            $this->audit->log($before ? 'event.updated' : 'event.created', $event, $before, $event->only(['name_en', 'type', 'starts_at', 'ends_at', 'theme_id', 'status', 'repeat_days', 'daily_start', 'daily_end']) + ['items' => count($items)], $actor, $business->id);

            return $event;
        }));
    }

    public function deleteEvent(Business $business, Event $event, User $actor): void
    {
        $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $event, $actor) {
            CampaignItem::where('item_type', 'event')->where('item_id', $event->id)->delete();
            $this->audit->log('event.deleted', $event, $event->only(['name_en', 'type', 'starts_at', 'ends_at']), [], $actor, $business->id);
            $event->delete();
        }));
    }

    /* ───────────── Campaigns ───────────── */

    public function saveCampaign(Business $business, ?Campaign $campaign, array $data, User $actor): Campaign
    {
        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $campaign, $data, $actor) {
            if ($campaign && in_array($campaign->state(), ['cancelled', 'completed'], true)) {
                throw ValidationException::withMessages(['name' => __('marketing.campaign_closed')]);
            }
            $campaign ??= new Campaign;
            $offers = Offer::whereIn('id', $data['offers'] ?? [])->pluck('id')->all();
            $events = Event::whereIn('id', $data['events'] ?? [])->pluck('id')->all();
            if (count($offers) !== count(array_unique($data['offers'] ?? [])) || count($events) !== count(array_unique($data['events'] ?? []))) {
                throw ValidationException::withMessages(['offers' => __('marketing.item_unknown')]);
            }
            $starts = self::fromLocal($data['starts_at'], $business->timezone);
            $ends = self::fromLocal($data['ends_at'], $business->timezone);
            $this->assertNoConflict($campaign, $starts, $ends, $data['theme_id'] ?? null, $offers, $events);

            $before = $campaign->exists ? $campaign->only(['name', 'starts_at', 'ends_at', 'theme_id']) + ['offers' => $campaign->itemIds('offer'), 'events' => $campaign->itemIds('event')] : [];
            $campaign->forceFill([
                'business_id' => $business->id, 'name' => $data['name'], 'kind' => $data['kind'] ?? 'custom', 'starts_at' => $starts, 'ends_at' => $ends,
                'theme_id' => $data['theme_id'] ?? null, 'status' => $campaign->status ?? 'draft',
            ])->save();

            CampaignItem::where('campaign_id', $campaign->id)->delete();
            foreach (['offer' => $offers, 'event' => $events] as $type => $ids) {
                foreach ($ids as $id) {
                    $item = new CampaignItem;
                    $item->forceFill(['business_id' => $business->id, 'campaign_id' => $campaign->id, 'item_type' => $type, 'item_id' => $id])->save();
                }
            }
            $campaign->load('items');
            $this->audit->log($before ? 'campaign.updated' : 'campaign.created', $campaign, $before, $campaign->only(['name', 'starts_at', 'ends_at', 'theme_id']) + ['offers' => $offers, 'events' => $events], $actor, $business->id);

            return $campaign;
        }));
    }

    /** activate | pause | resume | cancel. Row-locked so two clicks cannot race. */
    public function transition(Business $business, Campaign $campaign, string $action, User $actor): Campaign
    {
        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $campaign, $action, $actor) {
            $c = Campaign::with('items')->whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            $state = $c->state();
            $allowed = [
                'activate' => ['draft'],
                'pause' => ['scheduled', 'live'],
                'resume' => ['paused'],
                'cancel' => ['draft', 'scheduled', 'live', 'paused'],
            ];
            if (! in_array($state, $allowed[$action] ?? [], true)) {
                throw ValidationException::withMessages(['campaign' => __('marketing.cannot_'.$action)]);
            }
            if (in_array($action, ['activate', 'resume'], true)) {
                $this->assertNoConflict($c, $c->starts_at, $c->ends_at, $c->theme_id, $c->itemIds('offer'), $c->itemIds('event'));
            }
            $before = ['status' => $c->status];
            match ($action) {
                'activate' => $c->forceFill(['status' => 'active', 'activated_by' => $actor->id, 'activated_at' => now()]),
                'pause' => $c->forceFill(['status' => 'paused', 'paused_at' => now()]),
                'resume' => $c->forceFill(['status' => 'active', 'paused_at' => null]),
                'cancel' => $c->forceFill(['status' => 'cancelled', 'cancelled_at' => now()]),
            };
            $c->save();
            $this->audit->log('campaign.'.$action, $c, $before, ['status' => $c->status], $actor, $business->id);

            return $c;
        }));
    }

    public function deleteCampaign(Business $business, Campaign $campaign, User $actor): void
    {
        $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $campaign, $actor) {
            if (in_array($campaign->state(), ['scheduled', 'live', 'paused'], true)) {
                throw ValidationException::withMessages(['campaign' => __('marketing.cancel_first')]);
            }
            $this->audit->log('campaign.deleted', $campaign, $campaign->only(['name', 'status', 'starts_at', 'ends_at']), [], $actor, $business->id);
            $campaign->delete();
        }));
    }

    /**
     * Conflicts with another campaign that is still open (draft, scheduled, live or paused) and whose
     * dates overlap: both set a theme, or both contain the same offer or event.
     */
    public function assertNoConflict(Campaign $campaign, Carbon $starts, Carbon $ends, ?int $themeId, array $offers, array $events): void
    {
        $others = Campaign::with('items')->whereIn('status', ['draft', 'active', 'paused'])->where('ends_at', '>', now())
            ->when($campaign->exists, fn ($q) => $q->whereKeyNot($campaign->id))
            ->where('starts_at', '<', $ends)->where('ends_at', '>', $starts)->get();

        foreach ($others as $o) {
            if ($themeId && $o->theme_id) {
                throw ValidationException::withMessages(['theme_id' => __('marketing.conflict_theme', ['name' => $o->name])]);
            }
            if (array_intersect($offers, $o->itemIds('offer')) || array_intersect($events, $o->itemIds('event'))) {
                throw ValidationException::withMessages(['offers' => __('marketing.conflict_item', ['name' => $o->name])]);
            }
        }
    }
}
