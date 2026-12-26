<?php

namespace App\Actions;

use App\Enums\ActionStatus;
use App\Enums\ActorType;
use App\Jobs\DispatchSignedWebhookJob;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Services\AuditLogger;
use Illuminate\Validation\ValidationException;

class RetryDeadLetterDelivery
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function handle(WebhookDelivery $delivery, User $approver, ?string $ipAddress = null): WebhookDelivery
    {
        $delivery->loadMissing('actionRequest');
        $actionRequest = $delivery->actionRequest;

        if ($actionRequest->status !== ActionStatus::FailedDlq) {
            throw ValidationException::withMessages([
                'delivery' => 'Somente entregas na DLQ podem ser reprocessadas.',
            ]);
        }

        $actionRequest->update([
            'status' => ActionStatus::Approved,
        ]);

        $delivery->update([
            'attempts' => 0,
            'last_error' => null,
            'http_status' => null,
            'response_body' => null,
        ]);

        $this->auditLogger->record(
            $actionRequest->fresh(),
            ActorType::Human,
            $approver->id,
            'webhook.dlq_retried',
            $this->auditLogger->snapshot($actionRequest->fresh()),
            $ipAddress,
        );

        DispatchSignedWebhookJob::dispatch($actionRequest->fresh());

        return $delivery->fresh(['actionRequest']);
    }
}
