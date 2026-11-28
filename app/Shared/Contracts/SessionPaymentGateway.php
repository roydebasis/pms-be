<?php

namespace App\Shared\Contracts;

/**
 * Session-based gateway contract. SSLCommerz implements it; Stripe's
 * intent-based PaymentGateway remains separate.
 */
interface SessionPaymentGateway
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createSession(array $data): array;

    /**
     * @return array<string, mixed>
     */
    public function validate(string $validationId): array;

    /**
     * @return array<string, mixed>
     */
    public function queryBySession(string $sessionKey): array;

    /**
     * @return array<string, mixed>
     */
    public function queryByTransaction(string $tranId): array;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function initiateRefund(array $data): array;

    /**
     * @return array<string, mixed>
     */
    public function queryRefund(string $refundRefId): array;
}
