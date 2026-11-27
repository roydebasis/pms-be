<?php

namespace Database\Factories;

use App\Enums\RenterProfileStatus;
use App\Models\Organization;
use App\Models\OrganizationRenter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationRenter>
 */
class OrganizationRenterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'emergency_contact' => null,
            'status' => RenterProfileStatus::UNLINKED,
        ];
    }

    public function linked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => RenterProfileStatus::LINKED,
        ]);
    }
}
