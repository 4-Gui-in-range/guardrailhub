<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        abort_unless($request->user()?->is_approver, 403);

        $databaseNotification = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        $databaseNotification->markAsRead();

        $actionRequestId = $databaseNotification->data['action_request_id'] ?? null;

        if (is_numeric($actionRequestId)) {
            return redirect()->route('panel.actions.show', $actionRequestId);
        }

        return redirect()->route('panel.actions.index');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->is_approver, 403);

        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'Notificações marcadas como lidas.');
    }
}
