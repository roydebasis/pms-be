<?php

namespace Database\Factories;

use App\Models\Lease;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lease_id' => Lease::factory(),
            'organization_id' => null,
            'rent_charge_id' => null,
            'paid_by_user_id' => User::factory(),
            'amount' => 25000,
            'currency' => 'BDT',
            'method' => 'cash',
            'status' => 'succeeded',
        ];
    }

    public function configure(): static
    {
        // Keep organization_id consistent with the parent lease (D-39).
        return $this->afterMaking(function (Payment $payment): void {
            if ($payment->lease_id !== null) {
                $payment->organization_id = $payment->lease->organization_id;
            }
        });
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'failed',
        ]);
    }
}
