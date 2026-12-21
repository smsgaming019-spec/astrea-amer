<?php

namespace App\Support;

use App\Enums\BusinessStatus;
use App\Models\ActivationRequest;
use App\Models\Business;
use App\Models\Subscription;
use Illuminate\Support\Collection;

/**
 * "Needs attention" for the Super Admin, straight from the records. Nothing here is estimated.
 * Demo businesses (is_demo) are left out so they never look like real work.
 */
class AdminAttention
{
    /** How far ahead "upcoming renewals" looks. Owners are warned at 7 and 3 days; this gives ASTREA a head start. */
    public const RENEWAL_DAYS = 14;

    public function pendingRequests(?int $limit = null): Collection
    {
        return ActivationRequest::where('status', 'pending')->whereIn('business_id', $this->realIds())
            ->oldest('id')->when($limit, fn ($q) => $q->limit($limit))->get();
    }

    public function upcomingRenewals(?int $limit = null): Collection
    {
        return Subscription::where('status', 'active')->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now(), now()->addDays(self::RENEWAL_DAYS)])
            ->whereIn('business_id', $this->realIds())
            ->orderBy('expires_at')->when($limit, fn ($q) => $q->limit($limit))->get();
    }

    public function inGrace(?int $limit = null): Collection
    {
        return Subscription::where('status', 'grace')->whereIn('business_id', $this->realIds())
            ->orderBy('grace_ends_at')->when($limit, fn ($q) => $q->limit($limit))->get();
    }

    public function suspended(?int $limit = null): Collection
    {
        return Business::where('is_demo', false)->where('status', BusinessStatus::Suspended)
            ->orderByDesc('updated_at')->when($limit, fn ($q) => $q->limit($limit))->get();
    }

    /** Businesses still on a retired bundle or the old base plan: the Super Admin moves each to a plan. */
    public function legacyReview(?int $limit = null): Collection
    {
        return Subscription::whereNotNull('review_flagged_at')->whereIn('status', ['scheduled', 'active', 'grace'])->whereIn('business_id', $this->realIds())
            ->orderBy('business_id')->get()->unique('business_id')->values()->when($limit, fn ($c) => $c->take($limit));
    }

    /** One number for the navigation badge. */
    public function total(): int
    {
        $ids = $this->realIds();

        return ActivationRequest::where('status', 'pending')->whereIn('business_id', $ids)->count()
            + Subscription::where('status', 'active')->whereNotNull('expires_at')->whereBetween('expires_at', [now(), now()->addDays(self::RENEWAL_DAYS)])->whereIn('business_id', $ids)->count()
            + Subscription::where('status', 'grace')->whereIn('business_id', $ids)->count()
            + Business::where('is_demo', false)->where('status', BusinessStatus::Suspended)->count()
            + $this->legacyReview()->count();
    }

    private function realIds()
    {
        return Business::where('is_demo', false)->select('id');
    }
}
