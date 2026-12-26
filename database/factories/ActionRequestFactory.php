<?php

namespace Database\Factories;

use App\Enums\ActionStatus;
use App\Enums\RiskLevel;
use App\Models\ActionRequest;
use App\Models\Agent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ActionRequest>
 */
class ActionRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'agent_id' => Agent::factory(),
            'idempotency_key' => (string) Str::uuid(),
            'action_type' => 'refund_payment',
            'payload_json' => ['amount' => '50.00', 'currency' => 'BRL'],
            'ai_reasoning' => 'Cliente solicitou reembolso dentro da política.',
            'risk_level' => RiskLevel::Low,
            'status' => ActionStatus::AutoApproved,
            'callback_url' => 'https://example.com/callback',
            'expires_at' => now()->addHour(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'payload_json' => ['amount' => '5000.00', 'currency' => 'BRL'],
            'risk_level' => RiskLevel::High,
            'status' => ActionStatus::PendingApproval,
        ]);
    }

    public function failedDlq(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ActionStatus::FailedDlq,
        ]);
    }
}
