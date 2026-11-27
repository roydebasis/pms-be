<?php

namespace Database\Factories;

use App\Models\Lease;
use App\Models\LeaseOccupant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaseOccupant>
 */
class LeaseOccupantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lease_id' => Lease::factory(),
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'mobile' => null,
            'email' => null,
            'relationship' => fake()->randomElement(['spouse', 'child', 'parent', 'other']),
            'identity_document_type' => null,
            'identity_document_number' => null,
            'date_of_birth' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (LeaseOccupant $occupant): void {
            if ($occupant->lease_id !== null) {
                $occupant->organization_id = $occupant->lease->organization_id;
            }
        });
    }
}
