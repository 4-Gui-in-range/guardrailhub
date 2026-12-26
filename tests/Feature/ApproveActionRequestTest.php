<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Models\ActionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApproveActionRequestTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_401_when_approver_is_unauthenticated(): void
    {
        $actionRequest = ActionRequest::factory()->pending()->create();

        $this->postJson('/api/v1/actions/'.$actionRequest->id.'/approve')
            ->assertUnauthorized();
    }

    public function test_returns_403_when_user_is_not_an_approver(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $actionRequest = ActionRequest::factory()->pending()->create();

        $this->postJson('/api/v1/actions/'.$actionRequest->id.'/approve')
            ->assertForbidden();
    }

    public function test_returns_403_when_amount_exceeds_approval_limit(): void
    {
        Sanctum::actingAs(User::factory()->approver('100.00')->create());
        $actionRequest = ActionRequest::factory()->pending()->create();

        $this->postJson('/api/v1/actions/'.$actionRequest->id.'/approve')
            ->assertForbidden();
    }

    public function test_returns_403_when_pending_action_has_no_amount_and_approver_has_a_limit(): void
    {
        Sanctum::actingAs(User::factory()->approver('100.00')->create());
        $actionRequest = ActionRequest::factory()->pending()->create([
            'payload_json' => ['currency' => 'BRL'],
        ]);

        $this->postJson('/api/v1/actions/'.$actionRequest->id.'/approve')
            ->assertForbidden();
    }

    public function test_approver_can_approve_pending_action(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://example.com/*' => Http::response(['ok' => true], 200)]);

        $approver = User::factory()->approver()->create();
        Sanctum::actingAs($approver);
        $actionRequest = ActionRequest::factory()->pending()->create();

        $response = $this->postJson('/api/v1/actions/'.$actionRequest->id.'/approve');

        $response->assertOk()
            ->assertJsonPath('data.status', ActionStatus::Delivered->value);

        $this->assertDatabaseHas('action_requests', [
            'id' => $actionRequest->id,
            'status' => ActionStatus::Delivered->value,
            'decided_by' => $approver->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action_request_id' => $actionRequest->id,
            'event' => 'action.approved',
        ]);
    }
}
