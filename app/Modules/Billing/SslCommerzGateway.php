<?php

namespace App\Modules\Billing;

use App\Shared\Contracts\SessionPaymentGateway;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * SSLCommerz v4 gateway using Laravel's HTTP client. Credentials are injected
 * here so callers never handle them.
 */
final class SslCommerzGateway implements SessionPaymentGateway
{
    public function createSession(array $data): array
    {
        return $this->request('post', 'session', [
            'store_id' => config('sslcommerz.store_id'),
            'store_passwd' => config('sslcommerz.store_password'),
            ...$data,
        ]);
    }

    public function validate(string $validationId): array
    {
        return $this->request('get', 'validate', [
            'val_id' => $validationId,
            'store_id' => config('sslcommerz.store_id'),
            'store_passwd' => config('sslcommerz.store_password'),
            'v' => 1,
            'format' => 'json',
        ]);
    }

    public function queryBySession(string $sessionKey): array
    {
        return $this->request('get', 'transaction', [
            'sessionkey' => $sessionKey,
            'store_id' => config('sslcommerz.store_id'),
            'store_passwd' => config('sslcommerz.store_password'),
            'v' => 1,
            'format' => 'json',
        ]);
    }

    public function queryByTransaction(string $tranId): array
    {
        return $this->request('get', 'transaction', [
            'tran_id' => $tranId,
            'store_id' => config('sslcommerz.store_id'),
            'store_passwd' => config('sslcommerz.store_password'),
            'v' => 1,
            'format' => 'json',
        ]);
    }

    public function initiateRefund(array $data): array
    {
        return $this->request('get', 'transaction', [
            ...$data,
            'v' => 1,
            'format' => 'json',
            'store_id' => config('sslcommerz.store_id'),
            'store_passwd' => config('sslcommerz.store_password'),
        ]);
    }

    public function queryRefund(string $refundRefId): array
    {
        return $this->request('get', 'transaction', [
            'refund_ref_id' => $refundRefId,
            'store_id' => config('sslcommerz.store_id'),
            'store_passwd' => config('sslcommerz.store_password'),
            'v' => 1,
            'format' => 'json',
        ]);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function request(string $method, string $endpoint, array $params): array
    {
        $url = $this->baseUrl().(string) config('sslcommerz.endpoints.'.$endpoint);
        $timeout = (int) config('sslcommerz.timeout', 30);

        $response = $method === 'post'
            ? Http::asForm()->timeout($timeout)->post($url, $params)
            : Http::timeout($timeout)->get($url, $params);

        $response->throw();
        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('Invalid SSLCommerz response.');
        }

        return $data;
    }

    private function baseUrl(): string
    {
        $key = config('sslcommerz.test_mode') ? 'sandbox' : 'live';

        return (string) config('sslcommerz.domains.'.$key);
    }
}
