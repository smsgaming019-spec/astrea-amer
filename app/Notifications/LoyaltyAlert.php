<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Tells the owner a prize ran out, or that every prize is out of stock (the game is hidden until restocked). */
class LoyaltyAlert extends Notification
{
    public function __construct(public int $businessId, public string $alert, public ?string $prize = null)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => 'loyalty_alert', 'alert' => $this->alert, 'business_id' => $this->businessId, 'prize' => $this->prize];
    }
}
