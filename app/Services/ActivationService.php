<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\ActivationRequest;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Price;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\ActivationRequested;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Owner requests → Super Admin confirms payment outside the system → Super Admin unlocks.
 * A business can never unlock anything alone.
 */
class ActivationService
{
    public function __construct(
        private SubscriptionService $subscriptions,
        private AuditLogger $audit,
        private TenantContext $tenant,
    ) {
    }

    /**
     * The owner asks for a plan (or, from the renewal-only page, to renew). One open request per
     * business: a second one, even sent at the same moment, is refused. The price is captured from
     * the catalog on the server, never taken from the browser. Nothing is unlocked here.
     *
     * @param  array{amount?: ?float, reference?: ?string}  $payment  what the owner reports paying (a claim)
     */
    public function request(Business $business, ?Bundle $bundle, User $owner, ?string $message, array $payment = [], ?string $period = null, ?string $receiptPath = null): ActivationRequest
    {
        return DB::transaction(fn () => $this->tenant->forBusiness($business->id, function () use ($business, $bundle, $owner, $message, $payment, $period, $receiptPath) {
            Business::whereKey($business->id)->lockForUpdate()->first();

            if (ActivationRequest::where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['bundle_id' => __('admin.request_already_pending')]);
            }

            $current = app(EntitlementService::class)->currentPlan($business);
            if ($bundle?->isPlan() && $current && $current->tier >= $bundle->tier) {
                throw ValidationException::withMessages(['bundle_id' => __('owner.plan_not_higher')]);
            }

            $price = $bundle && $period
                ? Price::where('bundle_id', $bundle->id)->where('period', $period)->whereNull('active_to')->latest('id')->first()
                : null;

            $request = new ActivationRequest([
                'bundle_id' => $bundle?->id,
                'current_bundle_id' => $current?->id,
                'period' => $period,
                'quoted_amount' => $price?->amount,
                'quoted_currency' => $price?->currency,
                'message' => $message,
                'payment_amount' => $payment['amount'] ?? null,
                'payment_currency' => isset($payment['amount']) ? ($price?->currency ?? $business->currency) : null,
                'payment_reference' => $payment['reference'] ?? null,
                'receipt_path' => $receiptPath,
            ]);
            $request->forceFill(['requested_by' => $owner->id, 'status' => 'pending'])->save();

            $this->audit->log('activation.requested', $request, after: [
                'bundle' => $bundle?->key ?? 'base_plan', 'from' => $current?->key, 'period' => $period,
                'quoted' => $price ? $price->amount.' '.$price->currency : null, 'payment_reported' => $request->paymentReported(),
                'receipt' => $receiptPath !== null,
            ], actor: $owner, businessId: $business->id);
            Notification::send(User::where('role', Role::SuperAdmin->value)->where('status', 'active')->get(), new ActivationRequested($request));

            return $request;
        }));
    }
    public function approve(ActivationRequest $request, array $subscriptionData, User $actor, ?string $note = null): Subscription
    {
        return $this->tenant->asPlatform(fn () => DB::transaction(function () use ($request, $subscriptionData, $actor, $note) {
            $locked = ActivationRequest::whereKey($request->id)->lockForUpdate()->first();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['status' => __('admin.request_already_decided')]);
            }

            $business = Business::findOrFail($request->business_id);
            $bundle = $request->bundle_id ? Bundle::findOrFail($request->bundle_id) : null;

            $sub = $this->subscriptions->create($business, $bundle, $subscriptionData, $actor, $request->id);

            $locked->forceFill(['status' => 'approved', 'decided_by' => $actor->id, 'decided_at' => now(), 'decision_note' => $note])->save();
            $this->audit->log('activation.approved', $locked, after: ['subscription_id' => $sub->id], actor: $actor);
            $this->notifyOwners($locked);

            return $sub;
        }));
    }

    /**
     * The Super Admin confirms the owner's payment arrived. This records a fact; it does not enable
     * anything. Enabling stays a separate approval.
     */
    public function verifyPayment(ActivationRequest $request, User $actor): void
    {
        $this->tenant->asPlatform(fn () => DB::transaction(function () use ($request, $actor) {
            $locked = ActivationRequest::whereKey($request->id)->lockForUpdate()->first();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['status' => __('admin.request_already_decided')]);
            }
            if ($locked->paymentVerified()) {
                return;
            }

            $locked->forceFill(['payment_verified_at' => now(), 'payment_verified_by' => $actor->id])->save();
            $this->audit->log('activation.payment_verified', $locked, after: ['amount' => $locked->payment_amount, 'currency' => $locked->payment_currency, 'reference' => $locked->payment_reference], actor: $actor);
        }));
    }

    public function reject(ActivationRequest $request, User $actor, string $note): void
    {
        $this->tenant->asPlatform(fn () => DB::transaction(function () use ($request, $actor, $note) {
            $locked = ActivationRequest::whereKey($request->id)->lockForUpdate()->first();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['status' => __('admin.request_already_decided')]);
            }

            $locked->forceFill(['status' => 'rejected', 'decided_by' => $actor->id, 'decided_at' => now(), 'decision_note' => $note])->save();
            $this->audit->log('activation.rejected', $locked, after: ['note' => $note], actor: $actor);
            $this->notifyOwners($locked);
        }));
    }

    private function notifyOwners(ActivationRequest $request): void
    {
        $owners = User::where('business_id', $request->business_id)->where('role', Role::Owner->value)->where('status', 'active')->get();
        Notification::send($owners, new \App\Notifications\ActivationDecided($request));
    }
}
