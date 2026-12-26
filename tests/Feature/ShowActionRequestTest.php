<?php

namespace Tests\Feature;

use App\Models\ActionRequest;
use App\Models\Agent;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\InteractsWithAgents;
use Tests\TestCase;

class ShowActionRequestTest extends TestCase
{
    use InteractsWithAgents;
    use LazilyRefreshDatabase;

    public function test_agent_can_poll_own_action_status(): void
    {
        ['agent' => $agent, 'api_key' => $apiKey] = $this->createAgentWithPolicy();
        $actionRequest = ActionRequest::factory()->pending()->create(['agent_id' => $agent->id]);

        $response = $this->getJson('/api/v1/actions/'.$actionRequest->id, $this->agentHeaders($apiKey));

        $response->assertOk()
            ->assertJsonPath('data.id', $actionRequest->id)
            ->assertJsonPath('data.status', 'PENDING_APPROVAL');
    }

    public function test_returns_404_when_action_belongs_to_another_agent(): void
    {
        ['api_key' => $apiKey] = $this->createAgentWithPolicy();
        $otherAction = ActionRequest::factory()->pending()->create([
            'agent_id' => Agent::factory(),
        ]);

        $response = $this->getJson('/api/v1/actions/'.$otherAction->id, $this->agentHeaders($apiKey));

        $response->assertNotFound();
    }
}
