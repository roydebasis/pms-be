<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\PaymentProof;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentProof>
 */
class PaymentProofFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory(),
            'lease_id' => Payment::factory(),
            'path' => 'payment-proofs/'.$this->faker->uuid().'.pdf',
            'original_name' => 'proof.pdf',
            'mime' => 'application/pdf',
            'size' => 1024,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (PaymentProof $proof): void {
            $proof->update(['lease_id' => $proof->payment->lease_id]);
        });
    }
}
