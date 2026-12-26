<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Models\ActionRequest;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ExpirePendingActionRequestsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_expired_pending_action_is_rejected_by_the_system(): void
    {
        $this->freezeTime();

        $actionRequest = ActionRequest::factory()->pending()->create([
            'expires_at' => now()->subMinute(),
        ]);

        $this->artisan('guardrail:expire-pending-actions')
            ->assertSuccessful();

        $this->assertDatabaseHas('action_requests', [
            'id' => $actionRequest->id,
            'status' => ActionStatus::Rejected->value,
            'rejection_reason' => 'SLA expirado sem decisão humana.',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action_request_id' => $actionRequest->id,
            'event' => 'action.expired',
        ]);
    }
}
