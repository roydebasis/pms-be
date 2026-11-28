<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\PaymentRefund;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentRefund>
 */
class PaymentRefundFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory(),
            'refund_trans_id' => 'RFD'.strtoupper(Str::random(18)),
            'amount' => fake()->randomFloat(2, 10, 500),
            'remarks' => 'Test refund',
            'status' => PaymentRefund::PENDING,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (PaymentRefund $refund): void {
            $refund->organization_id = $refund->payment->organization_id;
        });
    }
}
