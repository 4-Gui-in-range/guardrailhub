<?php

namespace App\Notifications;

use App\Models\User;
use App\Services\WebPushSender;
use Illuminate\Notifications\Notification;

class WebPushChannel
{
    public function __construct(private WebPushSender $webPushSender) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! config('guardrail.notifications.webpush_enabled')) {
            return;
        }

        if (! $notifiable instanceof User || ! method_exists($notification, 'toWebPush')) {
            return;
        }

        $payload = $notification->toWebPush($notifiable);

        foreach ($notifiable->pushSubscriptions as $subscription) {
            $this->webPushSender->send($subscription, $payload);
        }
    }
}
