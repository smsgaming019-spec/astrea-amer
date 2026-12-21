<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\BusinessFeature;
use App\Models\Feature;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Tenancy\TenantContext;

/**
 * The single server-side answer to "is this feature on for this business?".
 * Every optional feature starts locked. Only the Super Admin unlocks (through a subscription).
 */
class EntitlementService
{
    public function __construct(private TenantContext $tenant, private AuditLogger $audit)
    {
    }

    /** Create a locked row for every optional feature the business does not have yet. */
    public function syncLockedFeatures(Business $business): void
    {
        $this->tenant->asPlatform(function () use ($business) {
            $existing = BusinessFeature::where('business_id', $business->id)->pluck('feature_id')->all();

            Feature::where('is_core', false)->whereNotIn('id', $existing)->get()
                ->each(fn (Feature $f) => (new BusinessFeature)->forceFill([
                    'business_id' => $business->id,
                    'feature_id' => $f->id,
                    'status' => 'locked',
                    'locked_at' => now(),
                ])->save());
        });
    }

    public function syncAllBusinesses(): void
    {
        Business::query()->each(fn (Business $b) => $this->syncLockedFeatures($b));
    }

    public function isEnabled(Business|int $business, string $featureKey): bool
    {
        $businessId = $business instanceof Business ? $business->id : $business;

        // One query: the feature and this business's row for it (no row = locked).
        $row = DB::table('features')
            ->leftJoin('business_features as bf', fn ($join) => $join->on('bf.feature_id', '=', 'features.id')->where('bf.business_id', '=', $businessId))
            ->where('features.key', $featureKey)
            ->first(['features.is_core', 'bf.status']);

        if (! $row) {
            return false;
        }

        return (bool) $row->is_core || in_array($row->status, ['active', 'grace'], true);
    }

    /**
     * Recalculate every optional feature of a business from its open subscriptions. A feature is
     * active if any active subscription grants it, grace if only subscriptions in grace do, else
     * locked. Plans overlap (Growth includes Essential), so features are never locked per bundle.
     */
    public function recompute(Business $business, ?User $actor = null): void
    {
        $this->syncLockedFeatures($business);

        $this->tenant->asPlatform(function () use ($business, $actor) {
            $granted = []; // feature_id => ['status' => active|grace, 'subscription_id' => id]
            Subscription::where('business_id', $business->id)->whereIn('status', ['active', 'grace'])->whereNotNull('bundle_id')
                ->orderByRaw("status = 'active' desc")->orderByDesc('id')->get()
                ->each(function (Subscription $sub) use (&$granted) {
                    $bundle = Bundle::with('features')->find($sub->bundle_id);
                    foreach ($bundle?->features ?? [] as $feature) {
                        if (! isset($granted[$feature->id]) || ($granted[$feature->id]['status'] === 'grace' && $sub->status === 'active')) {
                            $granted[$feature->id] = ['status' => $sub->status, 'subscription_id' => $sub->id];
                        }
                    }
                });

            BusinessFeature::where('business_id', $business->id)->get()->each(function (BusinessFeature $row) use ($granted, $actor) {
                $want = $granted[$row->feature_id] ?? null;
                if ($want === null) {
                    if ($row->status !== 'locked') {
                        $row->forceFill(['status' => 'locked', 'locked_at' => now()])->save();
                    }

                    return;
                }
                if ($row->status !== $want['status'] || $row->subscription_id !== $want['subscription_id']) {
                    $row->forceFill([
                        'status' => $want['status'],
                        'subscription_id' => $want['subscription_id'],
                        'unlocked_by' => $row->status === 'locked' ? $actor?->id : $row->unlocked_by,
                        'unlocked_at' => $row->status === 'locked' ? now() : $row->unlocked_at,
                        'locked_at' => null,
                    ])->save();
                }
            });
        });
    }

    /** @param  'active'|'grace'  $status  kept for callers; the subscription's own status decides. */
    public function unlockBundle(Business $business, Bundle $bundle, Subscription $subscription, ?User $actor, string $status = 'active'): void
    {
        $this->recompute($business, $actor);
        $this->audit->log('bundle.unlocked', $subscription, after: ['bundle' => $bundle->key, 'status' => $status], actor: $actor, businessId: $business->id);
    }

    /** Locks what this bundle granted, except features another open subscription still grants. */
    public function lockBundle(Business $business, Bundle $bundle, ?User $actor, string $reason): void
    {
        $this->recompute($business, $actor);
        $this->audit->log('bundle.locked', $business, after: ['bundle' => $bundle->key, 'reason' => $reason], actor: $actor, businessId: $business->id);
    }

    /** The highest open plan of a business (active or in grace), or null. */
    public function currentPlan(Business $business): ?Bundle
    {
        return $this->tenant->asPlatform(fn () => Bundle::whereNotNull('tier')
            ->whereIn('id', Subscription::where('business_id', $business->id)->whereIn('status', ['active', 'grace'])->select('bundle_id'))
            ->orderByDesc('tier')->first());
    }
    /** Status of each bundle for one business: locked | active | grace | partial. */
    public function bundleStatuses(Business $business): array
    {
        $rows = $this->tenant->asPlatform(fn () => BusinessFeature::where('business_id', $business->id)->get()->keyBy('feature_id'));

        // Plans follow the current plan: it and every lower plan share its status, higher plans are locked.
        $current = $this->currentPlan($business);
        $currentStatus = $current ? ($this->tenant->asPlatform(fn () => Subscription::where('business_id', $business->id)->where('bundle_id', $current->id)->whereIn('status', ['active', 'grace'])->value('status')) ?? 'active') : null;

        return Bundle::with('features')->orderBy('sort')->get()->mapWithKeys(function (Bundle $bundle) use ($rows, $current, $currentStatus) {
            if ($bundle->isPlan()) {
                return [$bundle->id => $current && $bundle->tier <= $current->tier ? $currentStatus : 'locked'];
            }
            $statuses = $bundle->features->map(fn ($f) => $rows[$f->id]->status ?? 'locked')->unique()->values();

            return [$bundle->id => $statuses->count() === 1 ? $statuses->first() : ($statuses->isEmpty() ? 'locked' : 'partial')];
        })->all();
    }
}
