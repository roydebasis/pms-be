<?php

namespace Database\Factories;

use App\Models\MaintenanceRequest;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceRequest>
 */
class MaintenanceRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => Unit::factory(),
            'reported_by_user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'category' => fake()->randomElement(['plumbing', 'electrical', 'hvac', 'appliance', 'structural', 'pest', 'other']),
            'priority' => fake()->randomElement(['low', 'medium', 'high', 'emergency']),
            'status' => 'open',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (MaintenanceRequest $request): void {
            if ($request->unit_id !== null) {
                $request->organization_id = $request->unit->organization_id;
            }
        });
    }
}
