<?php

namespace Database\Factories;

use App\Enums\LlmProvider;
use App\Models\Tenant;
use App\Models\UsageLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UsageLog>
 */
class UsageLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'provider' => LlmProvider::Fake,
            'model' => 'fake-mini',
            'input_tokens' => 12,
            'output_tokens' => 8,
            'estimated_cost_cents' => 1,
            'latency_ms' => 40,
            'pii_redacted_count' => 0,
            'fallback_triggered' => false,
        ];
    }
}
