<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Property;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'property_id' => Property::factory(),
            'unit_number' => fake()->unique()->bothify('###?'),
            'bedrooms' => fake()->numberBetween(1, 4),
            'bathrooms' => fake()->numberBetween(1, 3),
            'square_feet' => fake()->numberBetween(400, 2000),
            'base_rent' => fake()->numberBetween(10000, 100000),
            'status' => 'vacant',
        ];
    }

    public function configure(): static
    {
        // Keep organization_id consistent with the parent property (D-39).
        return $this->afterMaking(function (Unit $unit): void {
            if ($unit->property_id !== null) {
                $unit->organization_id = $unit->property->organization_id;
            }
        });
    }
}
