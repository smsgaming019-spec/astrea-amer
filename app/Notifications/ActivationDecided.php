<?php

namespace App\Notifications;

use App\Models\ActivationRequest;
use Illuminate\Notifications\Notification;

/** Tells the business owner that ASTREA approved or rejected an activation or renewal request. */
class ActivationDecided extends Notification
{
    public function __construct(public ActivationRequest $request)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'activation_decided',
            'decision' => $this->request->status,
            'activation_request_id' => $this->request->id,
            'business_id' => $this->request->business_id,
            'bundle_id' => $this->request->bundle_id,
            'note' => $this->request->status === 'rejected' ? $this->request->decision_note : null,
        ];
    }
}
