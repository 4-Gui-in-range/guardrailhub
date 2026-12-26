<?php

namespace Database\Factories;

use App\Models\Agent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Agent>
 */
class AgentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'api_key_hash' => Agent::hashApiKey(Str::random(40)),
            'webhook_secret' => Str::random(32),
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'active' => false,
        ]);
    }

    public function withApiKey(string $plainTextKey): static
    {
        return $this->state(fn (array $attributes) => [
            'api_key_hash' => Agent::hashApiKey($plainTextKey),
        ]);
    }
}
