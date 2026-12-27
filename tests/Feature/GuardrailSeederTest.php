<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Models\ActionRequest;
use Database\Seeders\GuardrailSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class GuardrailSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_rerunning_seeder_restores_approved_demo_action_to_pending(): void
    {
        $this->freezeTime();
        $this->seed(GuardrailSeeder::class);

        $actionRequest = ActionRequest::query()
            ->where('idempotency_key', 'demo-pending-refund-1250')
            ->firstOrFail();

        $actionRequest->update([
            'status' => ActionStatus::Approved,
            'decided_at' => now(),
            'expires_at' => now()->subMinute(),
        ]);

        $this->seed(GuardrailSeeder::class);

        $actionRequest->refresh();

        $this->assertSame(ActionStatus::PendingApproval, $actionRequest->status);
        $this->assertNull($actionRequest->decided_by);
        $this->assertNull($actionRequest->decided_at);
        $this->assertTrue($actionRequest->expires_at->isFuture());
    }
}
