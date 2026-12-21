<?php

namespace App\Services;

use App\Enums\BusinessStatus;
use App\Enums\Role;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\SubscriptionStage;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Manual subscriptions. Payment is confirmed by the Super Admin outside the system.
 * Lifecycle: scheduled → active → (7-day warning, 3-day warning) → grace → expired. Data is never deleted.
 */
class SubscriptionService
{
    public const OPEN = ['scheduled', 'active', 'grace'];

    public function __construct(
        private EntitlementService $entitlements,
        private AuditLogger $audit,
        private TenantContext $tenant,
    ) {
    }

    public function create(Business $business, ?Bundle $bundle, array $data, User $actor, ?int $activationRequestId = null): Subscription
    {
        return $this->tenant->asPlatform(fn () => DB::transaction(function () use ($business, $bundle, $data, $actor, $activationRequestId) {
            // Lock the business row so two parallel submits cannot both create a subscription.
            Business::whereKey($business->id)->lockForUpdate()->first();

            $open = Subscription::where('business_id', $business->id)
                ->where('bundle_id', $bundle?->id)
                ->whereIn('status', self::OPEN)
                ->exists();

            if ($open) {
                throw ValidationException::withMessages(['bundle_id' => __('admin.subscription_exists')]);
            }

            $startsAt = $data['starts_at'];
            $sub = new Subscription;
            $sub->forceFill([
                'business_id' => $business->id,
                'bundle_id' => $bundle?->id,
                'price_id' => $data['price_id'] ?? null,
                'activation_request_id' => $activationRequestId,
                'amount' => $data['amount'],
                'currency' => $data['currency'],
                'period' => $data['period'],
                'starts_at' => $startsAt,
                'expires_at' => $data['expires_at'] ?? null,
                'grace_days' => $data['grace_days'],
                'status' => $startsAt->isFuture() ? 'scheduled' : 'active',
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ])->save();

            if ($bundle?->isPlan()) {
                $this->replaceOtherPlans($sub, $bundle, $actor);
            }
            if ($bundle && $sub->status === 'active') {
                $this->entitlements->unlockBundle($business, $bundle, $sub, $actor);
            }
            $this->reactivateAfterBasePlan($sub, $actor);

            $this->audit->log('subscription.created', $sub, after: $sub->only(['bundle_id', 'amount', 'currency', 'starts_at', 'expires_at', 'grace_days', 'status']), actor: $actor);

            return $sub;
        }));
    }

    public function renew(Subscription $sub, CarbonInterface $expiresAt, User $actor): Subscription
    {
        return $this->tenant->asPlatform(fn () => DB::transaction(function () use ($sub, $expiresAt, $actor) {
            if ($sub->status === 'cancelled') {
                throw ValidationException::withMessages(['expires_at' => __('admin.subscription_cancelled_cannot_renew')]);
            }

            if ($sub->status === 'expired' && $this->hasOtherOpen($sub)) {
                throw ValidationException::withMessages(['expires_at' => __('admin.subscription_exists')]);
            }

            $before = $sub->only(['status', 'expires_at']);
            $sub->forceFill([
                'expires_at' => $expiresAt,
                'status' => $sub->starts_at->isFuture() ? 'scheduled' : 'active',
                'grace_ends_at' => null,
                'warned_7d_at' => null,
                'warned_3d_at' => null,
                'warned_expired_at' => null,
            ])->save();

            if ($sub->status === 'active' && ($bundle = $this->bundleOf($sub))) {
                $this->entitlements->unlockBundle($this->businessOf($sub), $bundle, $sub, $actor);
            }
            $this->reactivateAfterBasePlan($sub, $actor);

            $this->audit->log('subscription.renewed', $sub, before: $before, after: $sub->only(['status', 'expires_at']), actor: $actor);

            return $sub;
        }));
    }

    public function cancel(Subscription $sub, User $actor, string $reason): Subscription
    {
        return $this->tenant->asPlatform(fn () => DB::transaction(function () use ($sub, $actor, $reason) {
            if (! in_array($sub->status, self::OPEN, true)) {
                throw ValidationException::withMessages(['reason' => __('admin.subscription_not_open')]);
            }

            $before = $sub->status;
            $sub->forceFill(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => $reason])->save();

            if ($bundle = $this->bundleOf($sub)) {
                $this->entitlements->lockBundle($this->businessOf($sub), $bundle, $actor, 'subscription_cancelled');
            }

            $this->audit->log('subscription.cancelled', $sub, before: ['status' => $before], after: ['status' => 'cancelled', 'reason' => $reason], actor: $actor);

            return $sub;
        }));
    }

    /**
     * Moves subscriptions through their stages and sends the three-stage warnings.
     * Runs hourly from the scheduler. Safe to run repeatedly.
     *
     * @return array<string, int> counts per transition
     */
    public function sweep(?CarbonInterface $now = null): array
    {
        $now ??= now();
        $counts = ['started' => 0, 'warned_7d' => 0, 'warned_3d' => 0, 'grace' => 0, 'expired' => 0];

        $this->tenant->asPlatform(function () use ($now, &$counts) {
            Subscription::where('status', 'scheduled')->where('starts_at', '<=', $now)->get()->each(function (Subscription $sub) use (&$counts) {
                $sub->forceFill(['status' => 'active'])->save();
                if ($bundle = $this->bundleOf($sub)) {
                    $this->entitlements->unlockBundle($this->businessOf($sub), $bundle, $sub, null);
                }
                $this->reactivateAfterBasePlan($sub, null);
                $this->audit->log('subscription.started', $sub);
                $counts['started']++;
            });

            Subscription::where('status', 'active')->whereNotNull('expires_at')->get()->each(function (Subscription $sub) use ($now, &$counts) {
                if ($sub->expires_at->lte($now)) {
                    DB::transaction(function () use ($sub, &$counts) {
                        $bundle = $this->bundleOf($sub);
                        if ($sub->grace_days > 0) {
                            $sub->forceFill(['status' => 'grace', 'grace_ends_at' => $sub->expires_at->copy()->addDays($sub->grace_days), 'warned_expired_at' => now()])->save();
                            if ($bundle) {
                                $this->entitlements->unlockBundle($this->businessOf($sub), $bundle, $sub, null, 'grace');
                            }
                            $this->notify($sub, 'grace');
                            $counts['grace']++;
                        } else {
                            $this->expire($sub, $bundle);
                            $counts['expired']++;
                        }
                    });

                    return;
                }

                $days = $now->diffInSeconds($sub->expires_at) / 86400;

                if ($days <= 3 && $sub->warned_3d_at === null) {
                    $sub->forceFill(['warned_3d_at' => now(), 'warned_7d_at' => $sub->warned_7d_at ?? now()])->save();
                    $this->notify($sub, 'warn_3d');
                    $counts['warned_3d']++;
                } elseif ($days <= 7 && $days > 3 && $sub->warned_7d_at === null) {
                    $sub->forceFill(['warned_7d_at' => now()])->save();
                    $this->notify($sub, 'warn_7d');
                    $counts['warned_7d']++;
                }
            });

            Subscription::where('status', 'grace')->where('grace_ends_at', '<=', $now)->get()->each(function (Subscription $sub) use (&$counts) {
                DB::transaction(fn () => $this->expire($sub, $this->bundleOf($sub)));
                $counts['expired']++;
            });
        });

        return $counts;
    }

    /** Days until the subscription locks (expiry, or end of grace). Null = no end date. */
    public static function daysLeft(Subscription $sub): ?int
    {
        $end = $sub->status === 'grace' ? $sub->grace_ends_at : $sub->expires_at;

        return $end ? (int) max(0, ceil(now()->diffInSeconds($end, false) / 86400)) : null;
    }

    private function expire(Subscription $sub, ?Bundle $bundle): void
    {
        $sub->forceFill(['status' => 'expired'])->save();
        if ($bundle) {
            $this->entitlements->lockBundle($this->businessOf($sub), $bundle, null, 'subscription_expired');
        }
        $this->audit->log('subscription.expired', $sub);

        if ($this->isBase($sub)) {
            if ($this->hasOpenBase($sub)) {
                $this->notify($sub, 'expired');

                return;
            }
            // Owner decision 2026-12-17: an ended base plan suspends the page and dashboard. Data is kept.
            // Since 2026-12-20 the plan (Essential/Growth/Premium) is the base plan.
            $this->suspendForBasePlan($this->businessOf($sub));
            $this->notify($sub, 'suspended');

            return;
        }

        $this->notify($sub, 'expired');
    }

    private function suspendForBasePlan(Business $business): void
    {
        $locked = Business::whereKey($business->id)->lockForUpdate()->first();
        if ($locked->status !== BusinessStatus::Active) {
            return; // already suspended by hand or archived: leave the Super Admin's decision alone
        }

        $locked->forceFill(['status' => BusinessStatus::Suspended, 'suspension_cause' => 'base_plan_expired'])->save();
        $this->audit->log('business.status_changed', $locked, before: ['status' => 'active'], after: ['status' => 'suspended', 'reason' => 'base_plan_expired'], businessId: $locked->id);
    }

    /** A base plan became active again: lift only a suspension that the system made itself. */
    private function reactivateAfterBasePlan(Subscription $sub, ?User $actor): void
    {
        if (! $this->isBase($sub) || $sub->status !== 'active') {
            return;
        }

        $locked = Business::whereKey($sub->business_id)->lockForUpdate()->first();
        if ($locked->status === BusinessStatus::Suspended && $locked->suspension_cause === 'base_plan_expired') {
            $locked->forceFill(['status' => BusinessStatus::Active, 'suspension_cause' => null])->save();
            $this->audit->log('business.status_changed', $locked, before: ['status' => 'suspended'], after: ['status' => 'active', 'reason' => 'base_plan_renewed'], actor: $actor, businessId: $locked->id);
        }
    }

    private function notify(Subscription $sub, string $stage): void
    {
        $recipients = User::where(function ($q) use ($sub) {
            $q->where('role', Role::SuperAdmin->value)
                ->orWhere(fn ($q) => $q->where('role', Role::Owner->value)->where('business_id', $sub->business_id));
        })->where('status', 'active')->get();

        Notification::send($recipients, new SubscriptionStage($sub, $stage));
    }

    /** The base plan of old (no bundle) or a plan: either one keeps the page and dashboard open. */
    private function isBase(Subscription $sub): bool
    {
        return $sub->bundle_id === null || (bool) Bundle::whereKey($sub->bundle_id)->whereNotNull('tier')->exists();
    }

    private function hasOpenBase(Subscription $sub): bool
    {
        return Subscription::where('business_id', $sub->business_id)->whereKeyNot($sub->id)->whereIn('status', self::OPEN)
            ->where(fn ($q) => $q->whereNull('bundle_id')->orWhereIn('bundle_id', Bundle::whereNotNull('tier')->select('id')))
            ->exists();
    }

    /**
     * A business has one plan. Recording a plan ends every other open plan, old base plan and
     * retired bundle of the business: now if the new plan starts now, otherwise when it starts.
     * Saved settings and data of features that end are kept (only access is locked).
     */
    private function replaceOtherPlans(Subscription $new, Bundle $plan, User $actor): void
    {
        $others = Subscription::where('business_id', $new->business_id)->whereKeyNot($new->id)->whereIn('status', self::OPEN)
            ->get();

        foreach ($others as $old) {
            $before = $old->only(['status', 'expires_at']);
            if ($new->status === 'active') {
                $old->forceFill(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => 'replaced_by_plan:'.$plan->key, 'review_flagged_at' => null])->save();
            } else {
                $end = $old->expires_at && $old->expires_at->lt($new->starts_at) ? $old->expires_at : $new->starts_at;
                $old->forceFill(['expires_at' => $end, 'grace_days' => 0, 'review_flagged_at' => null])->save();
            }
            $this->audit->log('subscription.replaced', $old, before: $before, after: $old->only(['status', 'expires_at']) + ['by_plan' => $plan->key, 'new_subscription_id' => $new->id], actor: $actor);
        }
    }

    private function hasOtherOpen(Subscription $sub): bool
    {
        return $this->tenant->asPlatform(fn () => Subscription::where('business_id', $sub->business_id)
            ->where('bundle_id', $sub->bundle_id)->whereKeyNot($sub->id)->whereIn('status', self::OPEN)->exists());
    }

    private function bundleOf(Subscription $sub): ?Bundle
    {
        return $sub->bundle_id ? Bundle::find($sub->bundle_id) : null;
    }

    private function businessOf(Subscription $sub): Business
    {
        return Business::withTrashed()->findOrFail($sub->business_id);
    }
}
