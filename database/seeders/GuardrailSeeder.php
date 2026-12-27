<?php

namespace Database\Seeders;

use App\Enums\ActionStatus;
use App\Enums\ActorType;
use App\Enums\LlmProvider;
use App\Enums\RiskLevel;
use App\Models\ActionPolicy;
use App\Models\ActionRequest;
use App\Models\Agent;
use App\Models\AuditLog;
use App\Models\ProviderConfig;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GuardrailSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'aprovador@guardrailhub.test'],
            [
                'name' => 'Aprovador',
                'password' => 'password',
                'is_approver' => true,
                'max_approval_amount' => null,
            ],
        );

        $plainTextKey = 'agent-demo-key';

        $financeAgent = Agent::query()->updateOrCreate(
            ['name' => 'Agente Financeiro'],
            [
                'api_key_hash' => Agent::hashApiKey($plainTextKey),
                'webhook_secret' => Str::random(32),
                'active' => true,
            ],
        );

        $registryAgent = Agent::query()->updateOrCreate(
            ['name' => 'Agente de Cadastro'],
            [
                'api_key_hash' => Agent::hashApiKey('agent-registry-demo-key'),
                'webhook_secret' => Str::random(32),
                'active' => true,
            ],
        );

        ActionPolicy::query()->updateOrCreate(
            ['action_type' => 'refund_payment'],
            [
                'max_auto_approve_amount' => '100.00',
                'requires_human' => false,
                'sla_minutes' => 60,
            ],
        );

        ActionPolicy::query()->updateOrCreate(
            ['action_type' => 'delete_customer_data'],
            [
                'max_auto_approve_amount' => null,
                'requires_human' => true,
                'sla_minutes' => 30,
            ],
        );

        $tenant = Tenant::query()->updateOrCreate(
            ['name' => 'Financeiro'],
            [
                'api_key_hash' => Tenant::hashApiKey('tenant-demo-key'),
                'monthly_budget_cents' => 10_000,
                'rate_limit_rpm' => 60,
                'active' => true,
            ],
        );

        ProviderConfig::query()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'priority' => 1],
            [
                'provider' => LlmProvider::OpenAi,
                'model' => 'gpt-4o-mini',
                'timeout_ms' => 8000,
            ],
        );

        ProviderConfig::query()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'priority' => 2],
            [
                'provider' => LlmProvider::Fake,
                'model' => 'fake-fallback',
                'timeout_ms' => 3000,
            ],
        );

        $this->seedPendingDemoAction(
            $financeAgent,
            'demo-pending-refund-5000',
            'refund_payment',
            ['amount' => '5000.00', 'currency' => 'BRL'],
            'Reembolso acima do teto automático da política.',
            60,
        );

        $this->seedPendingDemoAction(
            $registryAgent,
            'demo-pending-delete-customer',
            'delete_customer_data',
            ['customer_id' => 'cus_1842'],
            'Exclusão de dados cadastrais exige aprovação humana.',
            30,
        );

        $this->seedPendingDemoAction(
            $financeAgent,
            'demo-pending-refund-1250',
            'refund_payment',
            ['amount' => '1250.50', 'currency' => 'BRL'],
            'Estorno parcial solicitado após contestação do cliente.',
            60,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function seedPendingDemoAction(
        Agent $agent,
        string $idempotencyKey,
        string $actionType,
        array $payload,
        string $reasoning,
        int $slaMinutes,
    ): void {
        $actionRequest = ActionRequest::query()->updateOrCreate(
            [
                'agent_id' => $agent->id,
                'idempotency_key' => $idempotencyKey,
            ],
            [
                'action_type' => $actionType,
                'payload_json' => $payload,
                'ai_reasoning' => $reasoning,
                'risk_level' => RiskLevel::High,
                'status' => ActionStatus::PendingApproval,
                'callback_url' => 'https://example.com/callback',
                'decided_by' => null,
                'decided_at' => null,
                'expires_at' => now()->addMinutes($slaMinutes),
                'rejection_reason' => null,
            ],
        );

        if ($actionRequest->wasRecentlyCreated) {
            AuditLog::query()->create([
                'action_request_id' => $actionRequest->id,
                'actor_type' => ActorType::Agent,
                'actor_id' => $agent->id,
                'event' => 'action.created',
                'snapshot_json' => [
                    'id' => $actionRequest->id,
                    'status' => $actionRequest->status->value,
                    'risk_level' => $actionRequest->risk_level->value,
                    'action_type' => $actionRequest->action_type,
                    'payload_json' => $actionRequest->payload_json,
                    'decided_by' => $actionRequest->decided_by,
                    'rejection_reason' => $actionRequest->rejection_reason,
                ],
            ]);
        }
    }
}
