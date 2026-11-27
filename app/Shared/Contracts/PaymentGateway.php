<?php

namespace App\Shared\Contracts;

interface PaymentGateway
{
    /**
     * @param  array<string, mixed>  $metadata
     * @return array{id: string, client_secret: string}
     */
    public function createIntent(int $amount, string $currency, array $metadata): array;
}
