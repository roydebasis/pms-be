<?php

namespace Database\Factories;

use App\Models\Lease;
use App\Models\RentCharge;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentCharge>
 */
class RentChargeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $periodStart = Carbon::instance(fake()->unique()->dateTimeBetween('-3 years', 'now'))->startOfMonth();

        return [
            'lease_id' => Lease::factory(),
            'organization_id' => null,
            'period_start' => $periodStart,
            'period_end' => $periodStart->copy()->endOfMonth(),
            'due_date' => $periodStart->copy()->addDay(),
            'amount_due' => 25000,
            'amount_paid' => 0,
            'late_fee_applied' => 0,
            'status' => 'pending',
        ];
    }

    public function configure(): static
    {
        // Keep organization_id consistent with the parent lease (D-39).
        return $this->afterMaking(function (RentCharge $charge): void {
            if ($charge->lease_id !== null) {
                $charge->organization_id = $charge->lease->organization_id;
            }
        });
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'amount_paid' => $attributes['amount_due'],
            'status' => 'paid',
        ]);
    }
}
