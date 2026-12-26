<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActionRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'agent_id' => $this->agent_id,
            'idempotency_key' => $this->idempotency_key,
            'action_type' => $this->action_type,
            'payload' => $this->payload_json,
            'ai_reasoning' => $this->ai_reasoning,
            'risk_level' => $this->risk_level->value,
            'status' => $this->status->value,
            'callback_url' => $this->callback_url,
            'decided_by' => $this->decided_by,
            'decided_at' => $this->decided_at,
            'expires_at' => $this->expires_at,
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at,
        ];
    }
}
