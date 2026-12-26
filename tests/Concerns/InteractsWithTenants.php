<?php

namespace Tests\Concerns;

use App\Enums\LlmProvider;
use App\Models\ProviderConfig;
use App\Models\Tenant;

trait InteractsWithTenants
{
    /**
     * @return array{tenant: Tenant, api_key: string}
     */
    protected function createTenantWithProviders(
        LlmProvider $primary = LlmProvider::Fake,
        ?LlmProvider $fallback = LlmProvider::Fake,
        int $rateLimitRpm = 60,
        int $monthlyBudgetCents = 10_000,
    ): array {
        $apiKey = 'test-tenant-key';

        $tenant = Tenant::factory()->withApiKey($apiKey)->create([
            'rate_limit_rpm' => $rateLimitRpm,
            'monthly_budget_cents' => $monthlyBudgetCents,
        ]);

        ProviderConfig::factory()->create([
            'tenant_id' => $tenant->id,
            'priority' => 1,
            'provider' => $primary,
            'model' => $this->modelFor($primary),
            'timeout_ms' => 3000,
        ]);

        if ($fallback !== null) {
            ProviderConfig::factory()->create([
                'tenant_id' => $tenant->id,
                'priority' => 2,
                'provider' => $fallback,
                'model' => $fallback === LlmProvider::Fake ? 'fake-fallback' : $this->modelFor($fallback),
                'timeout_ms' => 3000,
            ]);
        }

        return ['tenant' => $tenant, 'api_key' => $apiKey];
    }

    /**
     * @return array<string, string>
     */
    protected function tenantHeaders(string $apiKey): array
    {
        return [
            'X-Tenant-Key' => $apiKey,
            'Accept' => 'application/json',
        ];
    }

    private function modelFor(LlmProvider $provider): string
    {
        return match ($provider) {
            LlmProvider::OpenAi => 'gpt-4o-mini',
            LlmProvider::Anthropic => 'claude-3-5-haiku-latest',
            LlmProvider::Gemini => 'gemini-2.0-flash',
            LlmProvider::Fake => 'fake-mini',
        };
    }

    /**
     * @param  list<array{role: string, content: string}>|null  $messages
     * @return array<string, mixed>
     */
    protected function chatPayload(?array $messages = null): array
    {
        return [
            'messages' => $messages ?? [
                ['role' => 'user', 'content' => 'Resuma o pedido de reembolso.'],
            ],
        ];
    }
}
