<?php

namespace App\Http\Resources;

use App\Support\GatewayCompletion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GatewayCompletion
 */
class GatewayChatResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var GatewayCompletion $completion */
        $completion = $this->resource;

        return [
            'id' => $completion->requestId,
            'provider' => $completion->provider->value,
            'model' => $completion->model,
            'content' => $completion->content,
            'fallback_triggered' => $completion->fallbackTriggered,
            'pii_redacted_count' => $completion->piiRedactedCount,
            'usage' => [
                'input_tokens' => $completion->inputTokens,
                'output_tokens' => $completion->outputTokens,
                'estimated_cost_cents' => $completion->estimatedCostCents,
                'latency_ms' => $completion->latencyMs,
            ],
        ];
    }
}
