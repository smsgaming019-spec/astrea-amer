<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountSetupLink extends Notification
{
    public function __construct(private string $url)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('notify.setup_subject', [], $notifiable->locale))
            ->line(__('notify.setup_intro', [], $notifiable->locale))
            ->action(__('notify.setup_action', [], $notifiable->locale), $this->url)
            ->line(__('notify.setup_expiry', [], $notifiable->locale));
    }
}
