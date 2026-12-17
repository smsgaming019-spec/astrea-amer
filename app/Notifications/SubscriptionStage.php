<?php

namespace App\Notifications;

use App\Models\Subscription;
use Illuminate\Notifications\Notification;

/**
 * In-app notice for the three-stage expiry warnings (7 days, 3 days, expiry/grace) and final lock.
 * Stored only as keys and ids, so the text is rendered in the reader's language.
 */
class SubscriptionStage extends Notification
{
    public function __construct(private Subscription $subscription, private string $stage)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'subscription_stage',
            'stage' => $this->stage,
            'subscription_id' => $this->subscription->id,
            'business_id' => $this->subscription->business_id,
            'bundle_id' => $this->subscription->bundle_id,
            'expires_at' => $this->subscription->expires_at?->toIso8601String(),
            'grace_ends_at' => $this->subscription->grace_ends_at?->toIso8601String(),
        ];
    }
}
