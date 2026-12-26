<?php

namespace App\Actions;

use App\Enums\ActionStatus;
use App\Enums\ActorType;
use App\Jobs\DispatchSignedWebhookJob;
use App\Jobs\NotifyApproverJob;
use App\Models\ActionRequest;
use App\Models\Agent;
use App\Services\AuditLogger;
use App\Services\CallbackUrlGuard;
use App\Services\PolicyEngine;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CreateActionRequest
{
    public function __construct(
        private PolicyEngine $policyEngine,
        private CallbackUrlGuard $callbackUrlGuard,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{action_type: string, payload: array<string, mixed>, ai_reasoning: string, callback_url: string}  $data
     * @return array{action: ActionRequest, replayed: bool}
     */
    public function handle(Agent $agent, string $idempotencyKey, array $data, ?string $ipAddress = null): array
    {
        $existing = ActionRequest::query()
            ->whereBelongsTo($agent)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing !== null) {
            return ['action' => $existing, 'replayed' => true];
        }

        $this->callbackUrlGuard->assertSafe($data['callback_url']);

        $decision = $this->policyEngine->evaluate($data['action_type'], $data['payload']);

        try {
            $actionRequest = DB::transaction(function () use ($agent, $idempotencyKey, $data, $decision, $ipAddress) {
                $actionRequest = ActionRequest::query()->create([
                    'agent_id' => $agent->id,
                    'idempotency_key' => $idempotencyKey,
                    'action_type' => $data['action_type'],
                    'payload_json' => $data['payload'],
                    'ai_reasoning' => $data['ai_reasoning'],
                    'risk_level' => $decision['risk_level'],
                    'status' => $decision['status'],
                    'callback_url' => $data['callback_url'],
                    'expires_at' => now()->addMinutes($decision['sla_minutes']),
                ]);

                $this->auditLogger->record(
                    $actionRequest,
                    ActorType::Agent,
                    $agent->id,
                    'action.created',
                    $this->auditLogger->snapshot($actionRequest),
                    $ipAddress,
                );

                return $actionRequest;
            });
        } catch (UniqueConstraintViolationException) {
            $replayed = ActionRequest::query()
                ->whereBelongsTo($agent)
                ->where('idempotency_key', $idempotencyKey)
                ->firstOrFail();

            return ['action' => $replayed, 'replayed' => true];
        }

        if ($actionRequest->status === ActionStatus::AutoApproved) {
            DispatchSignedWebhookJob::dispatch($actionRequest)->afterCommit();
        }

        if ($actionRequest->status === ActionStatus::PendingApproval) {
            NotifyApproverJob::dispatch($actionRequest)->afterCommit();
        }

        return ['action' => $actionRequest->fresh(), 'replayed' => false];
    }
}
