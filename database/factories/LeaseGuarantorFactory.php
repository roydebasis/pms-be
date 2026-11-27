<?php

namespace Database\Factories;

use App\Models\Lease;
use App\Models\LeaseGuarantor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaseGuarantor>
 */
class LeaseGuarantorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lease_id' => Lease::factory(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'portal_access' => false,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (LeaseGuarantor $guarantor): void {
            if ($guarantor->lease_id !== null) {
                $guarantor->organization_id = $guarantor->lease->organization_id;
            }
        });
    }
}
