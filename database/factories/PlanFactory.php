<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true).' Plan',
            'slug' => fake()->unique()->slug(2),
            'amount' => fake()->randomElement([0, 1999, 4999, 9999]),
            'currency' => 'BDT',
            'billing_interval' => fake()->randomElement(['monthly', 'yearly']),
            'trial_days' => fake()->randomElement([0, 7, 15]),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
