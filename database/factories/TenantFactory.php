<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'api_key_hash' => Tenant::hashApiKey(Str::random(40)),
            'monthly_budget_cents' => 10_000,
            'rate_limit_rpm' => 60,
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
            'api_key_hash' => Tenant::hashApiKey($plainTextKey),
        ]);
    }
}
