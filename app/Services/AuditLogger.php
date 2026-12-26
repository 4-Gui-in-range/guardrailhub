<?php

namespace App\Services;

use App\Enums\ActorType;
use App\Models\ActionRequest;
use App\Models\AuditLog;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function record(
        ActionRequest $actionRequest,
        ActorType $actorType,
        ?int $actorId,
        string $event,
        array $snapshot,
        ?string $ipAddress = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'action_request_id' => $actionRequest->id,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'event' => $event,
            'snapshot_json' => $snapshot,
            'ip_address' => $ipAddress,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(ActionRequest $actionRequest): array
    {
        return [
            'id' => $actionRequest->id,
            'status' => $actionRequest->status->value,
            'risk_level' => $actionRequest->risk_level->value,
            'action_type' => $actionRequest->action_type,
            'payload_json' => $actionRequest->payload_json,
            'decided_by' => $actionRequest->decided_by,
            'rejection_reason' => $actionRequest->rejection_reason,
        ];
    }
}
