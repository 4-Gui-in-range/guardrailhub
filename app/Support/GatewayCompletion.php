<?php

namespace App\Support;

use App\Enums\LlmProvider;

class GatewayCompletion
{
    public function __construct(
        public LlmProvider $provider,
        public string $model,
        public string $content,
        public int $inputTokens,
        public int $outputTokens,
        public int $estimatedCostCents,
        public int $latencyMs,
        public int $piiRedactedCount,
        public bool $fallbackTriggered,
        public string $requestId,
    ) {}
}
