<?php

namespace Tests\Concerns;

use App\Models\ActionPolicy;
use App\Models\Agent;

trait InteractsWithAgents
{
    /**
     * @return array{agent: Agent, api_key: string}
     */
    protected function createAgentWithPolicy(string $actionType = 'refund_payment'): array
    {
        $apiKey = 'test-agent-key';

        $agent = Agent::factory()->withApiKey($apiKey)->create();

        ActionPolicy::factory()->create([
            'action_type' => $actionType,
            'max_auto_approve_amount' => '100.00',
            'requires_human' => false,
            'sla_minutes' => 60,
        ]);

        return ['agent' => $agent, 'api_key' => $apiKey];
    }

    /**
     * @return array<string, string>
     */
    protected function agentHeaders(string $apiKey, string $idempotencyKey = 'idem-1'): array
    {
        return [
            'Authorization' => 'Bearer '.$apiKey,
            'Idempotency-Key' => $idempotencyKey,
            'Accept' => 'application/json',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function actionPayload(string $amount = '50.00'): array
    {
        return [
            'action_type' => 'refund_payment',
            'payload' => ['amount' => $amount, 'currency' => 'BRL'],
            'ai_reasoning' => 'Cliente pediu reembolso.',
            'callback_url' => 'https://example.com/callback',
        ];
    }
}
