<?php

namespace App\Jobs;

use App\Models\UsageLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecordGatewayUsageJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $tenantId,
        public string $provider,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
        public int $estimatedCostCents,
        public int $latencyMs,
        public int $piiRedactedCount,
        public bool $fallbackTriggered,
    ) {}

    public function handle(): void
    {
        UsageLog::query()->create([
            'tenant_id' => $this->tenantId,
            'provider' => $this->provider,
            'model' => $this->model,
            'input_tokens' => $this->inputTokens,
            'output_tokens' => $this->outputTokens,
            'estimated_cost_cents' => $this->estimatedCostCents,
            'latency_ms' => $this->latencyMs,
            'pii_redacted_count' => $this->piiRedactedCount,
            'fallback_triggered' => $this->fallbackTriggered,
        ]);
    }
}
