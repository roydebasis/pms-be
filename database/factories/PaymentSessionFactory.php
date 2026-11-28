<?php

namespace Database\Factories;

use App\Models\Lease;
use App\Models\PaymentSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentSession>
 */
class PaymentSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tran_id' => 'SSL'.strtoupper(Str::random(20)),
            'lease_id' => Lease::factory(),
            'amount' => fake()->randomFloat(2, 10, 1000),
            'currency' => 'BDT',
            'method' => 'sslcommerz',
            'payer_type' => 'user',
            'payer_id' => User::factory(),
            'status' => PaymentSession::PENDING,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (PaymentSession $session): void {
            $session->organization_id = $session->lease->organization_id;
        });
    }
}
