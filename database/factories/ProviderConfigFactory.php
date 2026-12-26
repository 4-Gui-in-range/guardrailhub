<?php

namespace Database\Factories;

use App\Enums\LlmProvider;
use App\Models\ProviderConfig;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderConfig>
 */
class ProviderConfigFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'priority' => 1,
            'provider' => LlmProvider::Fake,
            'model' => 'fake-mini',
            'timeout_ms' => 3000,
        ];
    }

    public function fallback(): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => 2,
            'provider' => LlmProvider::Fake,
            'model' => 'fake-fallback',
        ]);
    }

    public function openai(): static
    {
        return $this->state(fn (array $attributes) => [
            'provider' => LlmProvider::OpenAi,
            'model' => 'gpt-4o-mini',
        ]);
    }
}
