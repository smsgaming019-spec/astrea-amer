<?php

namespace App\Support;

use App\Models\Bundle;
use App\Models\Business;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use App\Support\Tenancy\TenantContext;

/**
 * Real data for the owner's permanent plan bar: what is active, how many days are left, what is due.
 * Stage: ok | warn_7d (gentle) | warn_3d (clear) | grace (ended, grace running).
 */
class PlanSummary
{
    public function __construct(private TenantContext $tenant)
    {
    }

    /** @return array{items: array<int, array{name: string, status: string, days: ?int, ends: mixed, grace_ends: mixed, stage: string}>, due: ?Invoice, due_count: int} */
    public function for(Business $business): array
    {
        return $this->tenant->forBusiness($business->id, function () use ($business) {
            $names = Bundle::all()->pluck('label', 'id');

            $items = Subscription::whereIn('status', ['active', 'grace'])->orderByRaw('bundle_id is not null')->orderBy('expires_at')->get()
                ->map(function (Subscription $s) use ($names) {
                    $days = SubscriptionService::daysLeft($s);
                    $stage = match (true) {
                        $s->status === 'grace' => 'grace',
                        $days !== null && $days <= 3 => 'warn_3d',
                        $days !== null && $days <= 7 => 'warn_7d',
                        default => 'ok',
                    };

                    return [
                        'name' => $s->bundle_id ? ($names[$s->bundle_id] ?? '—') : __('owner.base_plan'),
                        'status' => $s->status, 'days' => $days, 'ends' => $s->expires_at, 'grace_ends' => $s->grace_ends_at, 'stage' => $stage,
                    ];
                })->all();

            $unpaid = Invoice::where('status', 'issued')->orderByRaw('due_date is null')->orderBy('due_date')->get();

            return ['items' => $items, 'due' => $unpaid->first(), 'due_count' => $unpaid->count()];
        });
    }
}
