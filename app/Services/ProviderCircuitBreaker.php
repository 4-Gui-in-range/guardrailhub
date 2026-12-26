<?php

namespace App\Services;

use App\Enums\LlmProvider;
use App\Models\Tenant;
use Illuminate\Support\Facades\Redis;

class ProviderCircuitBreaker
{
    public function isOpen(Tenant $tenant, LlmProvider $provider): bool
    {
        return Redis::exists($this->openKey($tenant, $provider)) === 1;
    }

    public function recordSuccess(Tenant $tenant, LlmProvider $provider): void
    {
        Redis::del($this->failureKey($tenant, $provider), $this->openKey($tenant, $provider));
    }

    public function recordFailure(Tenant $tenant, LlmProvider $provider): void
    {
        $failures = (int) Redis::incr($this->failureKey($tenant, $provider));
        Redis::expire($this->failureKey($tenant, $provider), 60);

        if ($failures >= (int) config('guardrail.gateway.circuit_failure_threshold')) {
            Redis::setex(
                $this->openKey($tenant, $provider),
                (int) config('guardrail.gateway.circuit_open_seconds'),
                '1',
            );
        }
    }

    private function failureKey(Tenant $tenant, LlmProvider $provider): string
    {
        return 'circuit:fail:'.$tenant->id.':'.$provider->value;
    }

    private function openKey(Tenant $tenant, LlmProvider $provider): string
    {
        return 'circuit:open:'.$tenant->id.':'.$provider->value;
    }
}
