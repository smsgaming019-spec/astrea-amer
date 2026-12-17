<?php

namespace App\Notifications;

use App\Models\ActivationRequest;
use Illuminate\Notifications\Notification;

class ActivationRequested extends Notification
{
    public function __construct(private ActivationRequest $request)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'activation_requested',
            'activation_request_id' => $this->request->id,
            'business_id' => $this->request->business_id,
            'bundle_id' => $this->request->bundle_id,
        ];
    }
}
