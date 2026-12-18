<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\ActivationRequest;
use App\Models\Bundle;
use App\Models\Business;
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

    /** Called by the owner dashboard (Phase 3). */
    /** $bundle null = request to renew the base plan (from the renewal-only page). */
    public function request(Business $business, ?Bundle $bundle, User $owner, ?string $message, array $payment = []): ActivationRequest
    {
        return $this->tenant->forBusiness($business->id, function () use ($business, $bundle, $owner, $message, $payment) {
            if (ActivationRequest::where('bundle_id', $bundle?->id)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['bundle_id' => __('admin.request_already_pending')]);
            }

            $request = new ActivationRequest([
                'bundle_id' => $bundle?->id,
                'message' => $message,
                'payment_amount' => $payment['amount'] ?? null,
                'payment_currency' => isset($payment['amount']) ? $business->currency : null,
                'payment_reference' => $payment['reference'] ?? null,
            ]);
            $request->forceFill(['requested_by' => $owner->id, 'status' => 'pending'])->save();

            $this->audit->log('activation.requested', $request, after: ['bundle' => $bundle?->key ?? 'base_plan', 'payment_reported' => $request->paymentReported()], actor: $owner, businessId: $business->id);
            Notification::send(User::where('role', Role::SuperAdmin->value)->where('status', 'active')->get(), new ActivationRequested($request));

            return $request;
        });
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
