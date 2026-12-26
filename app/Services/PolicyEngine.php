<?php

namespace App\Services;

use App\Enums\ActionStatus;
use App\Enums\RiskLevel;
use App\Models\ActionPolicy;

class PolicyEngine
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{status: ActionStatus, risk_level: RiskLevel, sla_minutes: int}
     */
    public function evaluate(string $actionType, array $payload): array
    {
        $policy = ActionPolicy::query()->where('action_type', $actionType)->first();

        if ($policy === null || $policy->requires_human) {
            return $this->pending($policy?->sla_minutes ?? 60);
        }

        $amount = $payload['amount'] ?? null;

        if ($policy->max_auto_approve_amount !== null
            && ($amount === null || bccomp((string) $amount, (string) $policy->max_auto_approve_amount, 2) === 1)) {
            return $this->pending($policy->sla_minutes);
        }

        return [
            'status' => ActionStatus::AutoApproved,
            'risk_level' => RiskLevel::Low,
            'sla_minutes' => $policy->sla_minutes,
        ];
    }

    /**
     * @return array{status: ActionStatus, risk_level: RiskLevel, sla_minutes: int}
     */
    private function pending(int $slaMinutes): array
    {
        return [
            'status' => ActionStatus::PendingApproval,
            'risk_level' => RiskLevel::High,
            'sla_minutes' => $slaMinutes,
        ];
    }
}
