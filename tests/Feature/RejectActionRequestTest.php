<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Models\ActionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RejectActionRequestTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_422_when_reason_is_missing(): void
    {
        Sanctum::actingAs(User::factory()->approver()->create());
        $actionRequest = ActionRequest::factory()->pending()->create();

        $this->postJson('/api/v1/actions/'.$actionRequest->id.'/reject')
            ->assertUnprocessable()
            ->assertJsonPath('errors.reason.0', 'A justificativa da rejeição é obrigatória.');
    }

    public function test_approver_can_reject_pending_action_with_reason(): void
    {
        Sanctum::actingAs(User::factory()->approver()->create());
        $actionRequest = ActionRequest::factory()->pending()->create();

        $response = $this->postJson('/api/v1/actions/'.$actionRequest->id.'/reject', [
            'reason' => 'Valor incompatível com o pedido original.',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', ActionStatus::Rejected->value);

        $this->assertDatabaseHas('action_requests', [
            'id' => $actionRequest->id,
            'status' => ActionStatus::Rejected->value,
            'rejection_reason' => 'Valor incompatível com o pedido original.',
        ]);
    }
}
