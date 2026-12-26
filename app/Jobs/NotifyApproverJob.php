<?php

namespace App\Jobs;

use App\Models\ActionRequest;
use App\Models\User;
use App\Notifications\ActionPendingApprovalNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotifyApproverJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public ActionRequest $actionRequest) {}

    public function handle(): void
    {
        $actionRequest = $this->actionRequest->fresh();

        if ($actionRequest === null) {
            return;
        }

        $panelUrl = url('/panel/actions/'.$actionRequest->id);
        $message = sprintf(
            'Ação #%d (%s) aguarda aprovação. Painel: %s',
            $actionRequest->id,
            $actionRequest->action_type,
            $panelUrl,
        );

        Log::info($message, ['action_request_id' => $actionRequest->id]);

        User::query()
            ->where('is_approver', true)
            ->with('pushSubscriptions')
            ->get()
            ->each(function (User $approver) use ($actionRequest): void {
                $approver->notify(new ActionPendingApprovalNotification($actionRequest));
            });

        $this->notifySlack($message);
        $this->notifyDiscord($message);
    }

    private function notifySlack(string $message): void
    {
        $url = config('guardrail.notifications.slack_webhook_url');

        if (! is_string($url) || $url === '') {
            return;
        }

        Http::connectTimeout(3)->timeout(5)->post($url, ['text' => $message]);
    }

    private function notifyDiscord(string $message): void
    {
        $url = config('guardrail.notifications.discord_webhook_url');

        if (! is_string($url) || $url === '') {
            return;
        }

        Http::connectTimeout(3)->timeout(5)->post($url, ['content' => $message]);
    }
}
