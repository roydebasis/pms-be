<?php

namespace App\Modules\Billing;

use App\Shared\Contracts\PaymentGateway;
use Stripe\PaymentIntent;
use Stripe\Stripe;

class StripePaymentGateway implements PaymentGateway
{
    public function createIntent(int $amount, string $currency, array $metadata): array
    {
        Stripe::setApiKey((string) config('services.stripe.secret'));

        $intent = PaymentIntent::create([
            'amount' => $amount,
            'currency' => strtolower($currency),
            'metadata' => $metadata,
            'automatic_payment_methods' => ['enabled' => true],
        ]);

        return [
            'id' => $intent->id,
            'client_secret' => $intent->client_secret,
        ];
    }
}
