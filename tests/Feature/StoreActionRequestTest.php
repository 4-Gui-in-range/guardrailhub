<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Jobs\DispatchSignedWebhookJob;
use App\Jobs\NotifyApproverJob;
use App\Models\ActionRequest;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\InteractsWithAgents;
use Tests\TestCase;

class StoreActionRequestTest extends TestCase
{
    use InteractsWithAgents;
    use LazilyRefreshDatabase;

    public function test_returns_401_when_no_agent_token_is_provided(): void
    {
        $response = $this->postJson('/api/v1/actions', $this->actionPayload(), [
            'Idempotency-Key' => 'idem-1',
        ]);

        $response->assertUnauthorized();
    }

    public function test_returns_422_when_idempotency_key_is_missing(): void
    {
        ['api_key' => $apiKey] = $this->createAgentWithPolicy();

        $response = $this->postJson('/api/v1/actions', $this->actionPayload(), [
            'Authorization' => 'Bearer '.$apiKey,
            'Accept' => 'application/json',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.Idempotency-Key.0', 'O header Idempotency-Key é obrigatório.');
    }

    public function test_low_risk_action_is_auto_approved_and_returns_201(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://example.com/*' => Http::response(['ok' => true], 200)]);
        ['api_key' => $apiKey] = $this->createAgentWithPolicy();

        $response = $this->postJson('/api/v1/actions', $this->actionPayload('50.00'), $this->agentHeaders($apiKey));

        $response->assertCreated()
            ->assertJsonPath('data.status', ActionStatus::Delivered->value);

        $this->assertDatabaseHas('action_requests', [
            'idempotency_key' => 'idem-1',
            'status' => ActionStatus::Delivered->value,
        ]);
        $this->assertSame(1, AuditLog::query()->where('event', 'action.created')->count());
    }

    public function test_high_risk_action_stays_pending_and_notifies_approver(): void
    {
        Queue::fake([NotifyApproverJob::class, DispatchSignedWebhookJob::class]);
        ['api_key' => $apiKey] = $this->createAgentWithPolicy();

        $response = $this->postJson('/api/v1/actions', $this->actionPayload('5000.00'), $this->agentHeaders($apiKey));

        $response->assertCreated()
            ->assertJsonPath('data.status', ActionStatus::PendingApproval->value);

        Queue::assertPushed(NotifyApproverJob::class);
        Queue::assertNotPushed(DispatchSignedWebhookJob::class);
    }

    public function test_duplicate_idempotency_key_returns_original_action(): void
    {
        Queue::fake([NotifyApproverJob::class, DispatchSignedWebhookJob::class]);
        ['api_key' => $apiKey] = $this->createAgentWithPolicy();

        $first = $this->postJson('/api/v1/actions', $this->actionPayload('5000.00'), $this->agentHeaders($apiKey));
        $second = $this->postJson('/api/v1/actions', $this->actionPayload('10.00'), $this->agentHeaders($apiKey));

        $first->assertCreated();
        $second->assertOk()
            ->assertJsonPath('data.id', $first->json('data.id'))
            ->assertJsonPath('data.status', ActionStatus::PendingApproval->value);

        $this->assertSame(1, ActionRequest::query()->count());
    }

    public function test_missing_amount_stays_pending_when_policy_has_a_limit(): void
    {
        Queue::fake([NotifyApproverJob::class, DispatchSignedWebhookJob::class]);
        ['api_key' => $apiKey] = $this->createAgentWithPolicy();
        $payload = $this->actionPayload();
        $payload['payload'] = ['currency' => 'BRL'];

        $response = $this->postJson('/api/v1/actions', $payload, $this->agentHeaders($apiKey));

        $response->assertCreated()
            ->assertJsonPath('data.status', ActionStatus::PendingApproval->value);

        Queue::assertPushed(NotifyApproverJob::class);
        Queue::assertNotPushed(DispatchSignedWebhookJob::class);
    }

    public function test_returns_422_when_callback_url_is_invalid(): void
    {
        ['api_key' => $apiKey] = $this->createAgentWithPolicy();
        $payload = $this->actionPayload();
        $payload['callback_url'] = 'not-a-url';

        $response = $this->postJson('/api/v1/actions', $payload, $this->agentHeaders($apiKey));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['callback_url']);
    }
}
