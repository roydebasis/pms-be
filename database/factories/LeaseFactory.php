<?php

namespace Database\Factories;

use App\Models\Lease;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lease>
 */
class LeaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => Unit::factory(),
            'organization_id' => null,
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->addYear()->endOfMonth(),
            'monthly_rent' => 25000,
            'security_deposit' => 25000,
            'rent_due_day' => 1,
            'late_fee_grace_days' => 3,
            'late_fee_type' => 'flat',
            'late_fee_amount' => 0,
            'status' => 'active',
            'rent_increment_mode' => 'none',
        ];
    }

    public function configure(): static
    {
        // Keep organization_id consistent with the parent unit (D-39).
        return $this->afterMaking(function (Lease $lease): void {
            if ($lease->unit_id !== null) {
                $lease->organization_id = $lease->unit->organization_id;
            }
        });
    }
}
