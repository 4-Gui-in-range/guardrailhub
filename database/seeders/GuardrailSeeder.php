<?php

namespace Database\Seeders;

use App\Enums\LlmProvider;
use App\Models\ActionPolicy;
use App\Models\Agent;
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

        Agent::query()->updateOrCreate(
            ['name' => 'Agente Financeiro'],
            [
                'api_key_hash' => Agent::hashApiKey($plainTextKey),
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
    }
}
