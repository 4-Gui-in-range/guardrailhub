<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Models\ActionPolicy;
use App\Services\PolicyEngine;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PolicyEngineTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_amount_within_limit_is_auto_approved(): void
    {
        ActionPolicy::factory()->create([
            'action_type' => 'refund_payment',
            'max_auto_approve_amount' => '100.00',
            'requires_human' => false,
        ]);

        $decision = app(PolicyEngine::class)->evaluate('refund_payment', ['amount' => '100.00']);

        $this->assertSame(ActionStatus::AutoApproved, $decision['status']);
    }

    public function test_amount_above_limit_requires_human_approval(): void
    {
        ActionPolicy::factory()->create([
            'action_type' => 'refund_payment',
            'max_auto_approve_amount' => '100.00',
            'requires_human' => false,
        ]);

        $decision = app(PolicyEngine::class)->evaluate('refund_payment', ['amount' => '100.01']);

        $this->assertSame(ActionStatus::PendingApproval, $decision['status']);
    }

    public function test_missing_amount_requires_human_approval_when_policy_has_a_limit(): void
    {
        ActionPolicy::factory()->create([
            'action_type' => 'refund_payment',
            'max_auto_approve_amount' => '100.00',
            'requires_human' => false,
        ]);

        $decision = app(PolicyEngine::class)->evaluate('refund_payment', ['currency' => 'BRL']);

        $this->assertSame(ActionStatus::PendingApproval, $decision['status']);
    }

    public function test_unknown_action_type_requires_human_approval(): void
    {
        $decision = app(PolicyEngine::class)->evaluate('unknown_action', ['amount' => '1.00']);

        $this->assertSame(ActionStatus::PendingApproval, $decision['status']);
    }
}
