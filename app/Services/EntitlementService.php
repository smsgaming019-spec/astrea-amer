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

    /** @param  'active'|'grace'  $status */
    public function unlockBundle(Business $business, Bundle $bundle, Subscription $subscription, ?User $actor, string $status = 'active'): void
    {
        $this->syncLockedFeatures($business);

        $this->tenant->asPlatform(function () use ($business, $bundle, $subscription, $actor, $status) {
            BusinessFeature::where('business_id', $business->id)
                ->whereIn('feature_id', $bundle->features()->pluck('features.id'))
                ->update([
                    'status' => $status,
                    'subscription_id' => $subscription->id,
                    'unlocked_by' => $actor?->id,
                    'unlocked_at' => now(),
                    'locked_at' => null,
                    'updated_at' => now(),
                ]);
        });

        $this->audit->log('bundle.unlocked', $subscription, after: ['bundle' => $bundle->key, 'status' => $status], actor: $actor, businessId: $business->id);
    }

    public function lockBundle(Business $business, Bundle $bundle, ?User $actor, string $reason): void
    {
        $this->tenant->asPlatform(function () use ($business, $bundle) {
            BusinessFeature::where('business_id', $business->id)
                ->whereIn('feature_id', $bundle->features()->pluck('features.id'))
                ->update(['status' => 'locked', 'locked_at' => now(), 'updated_at' => now()]);
        });

        $this->audit->log('bundle.locked', $business, after: ['bundle' => $bundle->key, 'reason' => $reason], actor: $actor, businessId: $business->id);
    }

    /** Status of each bundle for one business: locked | active | grace | partial. */
    public function bundleStatuses(Business $business): array
    {
        $rows = $this->tenant->asPlatform(fn () => BusinessFeature::where('business_id', $business->id)->get()->keyBy('feature_id'));

        return Bundle::with('features')->orderBy('sort')->get()->mapWithKeys(function (Bundle $bundle) use ($rows) {
            $statuses = $bundle->features->map(fn ($f) => $rows[$f->id]->status ?? 'locked')->unique()->values();

            return [$bundle->id => $statuses->count() === 1 ? $statuses->first() : ($statuses->isEmpty() ? 'locked' : 'partial')];
        })->all();
    }
}
