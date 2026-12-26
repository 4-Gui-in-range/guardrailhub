<?php

namespace Database\Factories;

use App\Models\ActionPolicy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActionPolicy>
 */
class ActionPolicyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'action_type' => fake()->unique()->slug(2),
            'max_auto_approve_amount' => '100.00',
            'requires_human' => false,
            'sla_minutes' => 60,
        ];
    }

    public function requiresHuman(): static
    {
        return $this->state(fn (array $attributes) => [
            'requires_human' => true,
        ]);
    }
}
