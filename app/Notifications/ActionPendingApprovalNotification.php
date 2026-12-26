<?php

namespace App\Notifications;

use App\Models\ActionRequest;
use Illuminate\Notifications\Notification;

class ActionPendingApprovalNotification extends Notification
{
    public function __construct(public ActionRequest $actionRequest) {}

    /**
     * @return list<string|class-string>
     */
    public function via(object $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'action_request_id' => $this->actionRequest->id,
            'action_type' => $this->actionRequest->action_type,
            'title' => 'Ação aguardando aprovação',
            'body' => sprintf(
                'Ação #%d (%s) aguarda aprovação.',
                $this->actionRequest->id,
                $this->actionRequest->action_type,
            ),
            'url' => route('panel.actions.show', $this->actionRequest),
        ];
    }

    /**
     * @return array{title: string, body: string, url: string}
     */
    public function toWebPush(object $notifiable): array
    {
        $data = $this->toArray($notifiable);

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'url' => $data['url'],
        ];
    }
}
