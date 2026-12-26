<?php

namespace App\View\Composers;

use Illuminate\View\View;

class PanelLayoutComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();

        $view->with([
            'unreadNotifications' => $user?->unreadNotifications()->latest()->limit(8)->get() ?? collect(),
            'vapidPublicKey' => (string) config('guardrail.notifications.vapid.public_key'),
            'webPushEnabled' => (bool) config('guardrail.notifications.webpush_enabled'),
        ]);
    }
}
