<?php

namespace Tests\Feature;

use App\Enums\LlmProvider;
use App\Jobs\RecordGatewayUsageJob;
use App\Models\UsageLog;
use App\Services\TenantUsageLimiter;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Tests\Concerns\InteractsWithTenants;
use Tests\TestCase;

class GatewayChatTest extends TestCase
{
    use InteractsWithTenants;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Redis::connection()->flushdb();
    }

    public function test_returns_401_when_tenant_key_is_missing(): void
    {
        $this->postJson('/api/v1/gateway/chat', $this->chatPayload())
            ->assertUnauthorized();
    }

    public function test_returns_422_when_messages_are_missing(): void
    {
        ['api_key' => $apiKey] = $this->createTenantWithProviders();

        $this->postJson('/api/v1/gateway/chat', [], $this->tenantHeaders($apiKey))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['messages']);
    }

    public function test_scrubs_pii_before_calling_the_provider_and_restores_it_in_the_response(): void
    {
        Http::preventStrayRequests();
        config(['guardrail.gateway.openai_api_key' => 'test-openai-key']);
        ['api_key' => $apiKey] = $this->createTenantWithProviders(LlmProvider::OpenAi, LlmProvider::Fake);

        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [
                    ['message' => ['role' => 'assistant', 'content' => 'Cliente [CPF_1] confirmado.']],
                ],
                'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 8],
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/gateway/chat', $this->chatPayload([
            ['role' => 'user', 'content' => 'Consulte o CPF 529.982.247-25'],
        ]), $this->tenantHeaders($apiKey));

        $response->assertOk()
            ->assertJsonPath('data.content', 'Cliente 529.982.247-25 confirmado.')
            ->assertJsonPath('data.pii_redacted_count', 1)
            ->assertJsonPath('data.fallback_triggered', false);

        Http::assertSent(function ($request) {
            $body = $request->body();

            return str_contains($request->url(), 'api.openai.com')
                && ! str_contains($body, '529.982.247-25')
                && str_contains($body, '[CPF_1]');
        });
    }

    public function test_returns_429_when_monthly_budget_is_exhausted_without_calling_the_provider(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        config(['guardrail.gateway.openai_api_key' => 'test-openai-key']);

        ['tenant' => $tenant, 'api_key' => $apiKey] = $this->createTenantWithProviders(
            LlmProvider::OpenAi,
            monthlyBudgetCents: 50,
        );

        Redis::set('budget:'.$tenant->id.':'.now()->format('Y-m'), 50);

        $this->postJson('/api/v1/gateway/chat', $this->chatPayload(), $this->tenantHeaders($apiKey))
            ->assertStatus(429)
            ->assertJsonPath('message', 'Orçamento mensal esgotado.');

        Http::assertNothingSent();
    }

    public function test_returns_429_when_rate_limit_is_exceeded(): void
    {
        ['api_key' => $apiKey] = $this->createTenantWithProviders(rateLimitRpm: 1);

        $this->postJson('/api/v1/gateway/chat', $this->chatPayload(), $this->tenantHeaders($apiKey))
            ->assertOk();

        $this->postJson('/api/v1/gateway/chat', $this->chatPayload(), $this->tenantHeaders($apiKey))
            ->assertStatus(429)
            ->assertJsonPath('message', 'Limite de requisições excedido.');
    }

    public function test_falls_back_when_primary_provider_returns_server_error(): void
    {
        Http::preventStrayRequests();
        config(['guardrail.gateway.openai_api_key' => 'test-openai-key']);
        ['api_key' => $apiKey] = $this->createTenantWithProviders(LlmProvider::OpenAi, LlmProvider::Fake);

        Http::fake([
            'api.openai.com/*' => Http::response(['error' => 'unavailable'], 503),
        ]);

        $this->postJson('/api/v1/gateway/chat', $this->chatPayload(), $this->tenantHeaders($apiKey))
            ->assertOk()
            ->assertJsonPath('data.provider', LlmProvider::Fake->value)
            ->assertJsonPath('data.fallback_triggered', true);
    }

    public function test_opens_circuit_and_skips_primary_after_repeated_failures(): void
    {
        Http::preventStrayRequests();
        config([
            'guardrail.gateway.openai_api_key' => 'test-openai-key',
            'guardrail.gateway.circuit_failure_threshold' => 3,
        ]);
        ['tenant' => $tenant, 'api_key' => $apiKey] = $this->createTenantWithProviders(LlmProvider::OpenAi, LlmProvider::Fake);

        Http::fake([
            'api.openai.com/*' => Http::response(['error' => 'unavailable'], 503),
        ]);

        foreach (range(1, 3) as $attempt) {
            $this->postJson('/api/v1/gateway/chat', $this->chatPayload(), $this->tenantHeaders($apiKey))
                ->assertOk()
                ->assertJsonPath('data.fallback_triggered', true);
        }

        $this->assertSame(1, Redis::exists('circuit:open:'.$tenant->id.':'.LlmProvider::OpenAi->value));

        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [
                    ['message' => ['role' => 'assistant', 'content' => 'primario nao deveria responder']],
                ],
                'usage' => ['prompt_tokens' => 4, 'completion_tokens' => 4],
            ], 200),
        ]);

        $this->postJson('/api/v1/gateway/chat', $this->chatPayload(), $this->tenantHeaders($apiKey))
            ->assertOk()
            ->assertJsonPath('data.provider', LlmProvider::Fake->value)
            ->assertJsonPath('data.fallback_triggered', true);

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.openai.com'));
    }

    public function test_retries_primary_after_the_circuit_ttl_expires(): void
    {
        Http::preventStrayRequests();
        config([
            'guardrail.gateway.openai_api_key' => 'test-openai-key',
            'guardrail.gateway.circuit_failure_threshold' => 3,
            'guardrail.gateway.circuit_open_seconds' => 30,
        ]);
        ['tenant' => $tenant, 'api_key' => $apiKey] = $this->createTenantWithProviders(LlmProvider::OpenAi, LlmProvider::Fake);

        Http::fake([
            'api.openai.com/*' => Http::sequence()
                ->push(['error' => 'unavailable'], 503)
                ->push(['error' => 'unavailable'], 503)
                ->push(['error' => 'unavailable'], 503)
                ->push([
                    'choices' => [
                        ['message' => ['role' => 'assistant', 'content' => 'primario voltou']],
                    ],
                    'usage' => ['prompt_tokens' => 4, 'completion_tokens' => 4],
                ], 200),
        ]);

        foreach (range(1, 3) as $attempt) {
            $this->postJson('/api/v1/gateway/chat', $this->chatPayload(), $this->tenantHeaders($apiKey))
                ->assertOk();
        }

        $openKey = 'circuit:open:'.$tenant->id.':'.LlmProvider::OpenAi->value;
        $ttl = (int) Redis::ttl($openKey);
        $this->assertSame(1, Redis::exists($openKey));
        $this->assertGreaterThan(0, $ttl);
        $this->assertLessThanOrEqual(30, $ttl);

        Redis::del([$openKey]);
        $this->assertSame(0, Redis::exists($openKey));

        $this->postJson('/api/v1/gateway/chat', $this->chatPayload(), $this->tenantHeaders($apiKey))
            ->assertOk()
            ->assertJsonPath('data.provider', LlmProvider::OpenAi->value)
            ->assertJsonPath('data.content', 'primario voltou')
            ->assertJsonPath('data.fallback_triggered', false);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'api.openai.com'));
    }

    public function test_sends_system_instruction_to_anthropic(): void
    {
        Http::preventStrayRequests();
        config(['guardrail.gateway.anthropic_api_key' => 'test-anthropic-key']);
        ['api_key' => $apiKey] = $this->createTenantWithProviders(LlmProvider::Anthropic, LlmProvider::Fake);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['type' => 'text', 'text' => 'ok']],
                'usage' => ['input_tokens' => 8, 'output_tokens' => 2],
            ], 200),
        ]);

        $this->postJson('/api/v1/gateway/chat', $this->chatPayload([
            ['role' => 'system', 'content' => 'Responda em português.'],
            ['role' => 'user', 'content' => 'Olá'],
        ]), $this->tenantHeaders($apiKey))->assertOk();

        Http::assertSent(function ($request) {
            $payload = $request->data();

            return str_contains($request->url(), 'api.anthropic.com')
                && ($payload['system'] ?? null) === 'Responda em português.'
                && ($payload['messages'][0]['role'] ?? null) === 'user';
        });
    }

    public function test_sends_system_instruction_to_gemini(): void
    {
        Http::preventStrayRequests();
        config(['guardrail.gateway.gemini_api_key' => 'test-gemini-key']);
        ['api_key' => $apiKey] = $this->createTenantWithProviders(LlmProvider::Gemini, LlmProvider::Fake);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'ok']]]],
                ],
                'usageMetadata' => ['promptTokenCount' => 8, 'candidatesTokenCount' => 2],
            ], 200),
        ]);

        $this->postJson('/api/v1/gateway/chat', $this->chatPayload([
            ['role' => 'system', 'content' => 'Responda em português.'],
            ['role' => 'user', 'content' => 'Olá'],
        ]), $this->tenantHeaders($apiKey))->assertOk();

        Http::assertSent(function ($request) {
            $payload = $request->data();

            return str_contains($request->url(), 'generativelanguage.googleapis.com')
                && ($payload['systemInstruction']['parts'][0]['text'] ?? null) === 'Responda em português.'
                && ($payload['contents'][0]['role'] ?? null) === 'user';
        });
    }

    public function test_releases_budget_reservation_when_no_provider_responds(): void
    {
        Http::preventStrayRequests();
        config(['guardrail.gateway.openai_api_key' => 'test-openai-key']);
        ['tenant' => $tenant, 'api_key' => $apiKey] = $this->createTenantWithProviders(LlmProvider::OpenAi, null);

        Http::fake([
            'api.openai.com/*' => Http::response(['error' => 'unavailable'], 503),
        ]);

        $this->postJson('/api/v1/gateway/chat', $this->chatPayload(), $this->tenantHeaders($apiKey))
            ->assertStatus(502);

        $this->assertSame(0, (int) Redis::get('budget:'.$tenant->id.':'.now()->format('Y-m')));
    }

    public function test_second_reservation_is_rejected_when_budget_is_already_reserved(): void
    {
        ['tenant' => $tenant] = $this->createTenantWithProviders(monthlyBudgetCents: 1);
        $limiter = app(TenantUsageLimiter::class);

        $limiter->assertAllowed($tenant);

        $this->expectException(TooManyRequestsHttpException::class);
        $this->expectExceptionMessage('Orçamento mensal esgotado.');

        $limiter->assertAllowed($tenant);
    }

    public function test_records_usage_after_a_successful_completion(): void
    {
        Queue::fake([RecordGatewayUsageJob::class]);
        ['tenant' => $tenant, 'api_key' => $apiKey] = $this->createTenantWithProviders();

        $this->postJson('/api/v1/gateway/chat', $this->chatPayload(), $this->tenantHeaders($apiKey))
            ->assertOk();

        Queue::assertPushed(RecordGatewayUsageJob::class, function (RecordGatewayUsageJob $job) use ($tenant) {
            return $job->tenantId === $tenant->id;
        });
    }

    public function test_persists_usage_log_when_the_queue_runs_synchronously(): void
    {
        ['tenant' => $tenant, 'api_key' => $apiKey] = $this->createTenantWithProviders();

        $this->postJson('/api/v1/gateway/chat', $this->chatPayload(), $this->tenantHeaders($apiKey))
            ->assertOk();

        $this->assertDatabaseHas('usage_logs', [
            'tenant_id' => $tenant->id,
            'provider' => LlmProvider::Fake->value,
            'fallback_triggered' => false,
        ]);

        $this->assertSame(1, UsageLog::query()->count());
    }
}
