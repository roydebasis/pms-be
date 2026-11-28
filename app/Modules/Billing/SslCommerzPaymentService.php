<?php

namespace App\Modules\Billing;

use App\Actions\AllocatePaymentAction;
use App\Enums\PaymentStatus;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\PaymentSession;
use App\Models\RentCharge;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Localization\Money;
use App\Shared\Contracts\SessionPaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Orchestrates SSLCommerz sessions, IPN validation, reconciliation and refunds.
 * All state changes are idempotent by tran_id / refund_ref_id.
 */
final class SslCommerzPaymentService
{
    public function __construct(private readonly SessionPaymentGateway $gateway) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{session: PaymentSession, response: array<string, mixed>}
     */
    public function createSession(array $data, string $payerType, int $payerId): array
    {
        $lease = Lease::findOrFail((int) $data['lease_id']);
        $charge = isset($data['rent_charge_id'])
            ? RentCharge::findOrFail((int) $data['rent_charge_id'])
            : null;

        if ($charge !== null
            && ((int) $charge->lease_id !== $lease->id
                || (int) $charge->organization_id !== (int) $lease->organization_id)) {
            throw ValidationException::withMessages([
                'rent_charge_id' => 'The charge must belong to the same lease and organization.',
            ]);
        }

        $currency = strtoupper((string) ($data['currency'] ?? 'BDT'));
        if ($currency !== 'BDT') {
            throw ValidationException::withMessages([
                'currency' => 'SSLCommerz v1 accepts BDT payments only.',
            ]);
        }

        $amount = round((float) $data['amount'], 2);
        if ($amount < 10 || $amount > 500000) {
            throw ValidationException::withMessages([
                'amount' => 'SSLCommerz amount must be between 10.00 and 500000.00 BDT.',
            ]);
        }

        foreach (['success', 'fail', 'cancel', 'ipn'] as $callback) {
            if (config('sslcommerz.callbacks.'.$callback) === null) {
                throw ValidationException::withMessages([
                    'payment' => 'SSLCommerz callback URLs are not configured.',
                ]);
            }
        }

        $method = (string) $data['method'];
        $session = PaymentSession::create([
            'organization_id' => $lease->organization_id,
            'tran_id' => $this->newTranId(),
            'lease_id' => $lease->id,
            'rent_charge_id' => $charge?->id,
            'amount' => $amount,
            'currency' => $currency,
            'method' => $method,
            'channel' => in_array($method, ['bkash', 'nagad'], true) ? $method : null,
            'payer_type' => $payerType,
            'payer_id' => $payerId,
            'status' => PaymentSession::PENDING,
            'meta' => ['reference' => $data['reference'] ?? null],
            'expires_at' => now()->addMinutes(30),
        ]);

        $money = app(Money::class);
        $formatted = $money->format($amount);

        $response = $this->gateway->createSession([
            'total_amount' => $formatted,
            'currency' => $currency,
            'tran_id' => $session->tran_id,
            'product_category' => 'rent',
            'product_name' => 'Rent payment for lease '.$lease->id,
            'product_profile' => 'non-physical-goods',
            'success_url' => config('sslcommerz.callbacks.success'),
            'fail_url' => config('sslcommerz.callbacks.fail'),
            'cancel_url' => config('sslcommerz.callbacks.cancel'),
            'ipn_url' => config('sslcommerz.callbacks.ipn'),
            'emi_option' => 0,
            'cart' => json_encode([
                ['product' => 'Rent payment', 'quantity' => 1, 'amount' => $formatted, 'unit_price' => $formatted],
            ]),
            'product_amount' => $formatted,
            'vat' => '0.00',
            'discount_amount' => '0.00',
            'convenience_fee' => '0.00',
            'value_a' => (string) $lease->organization_id,
            'value_b' => (string) $lease->id,
            'value_c' => $charge === null ? '' : (string) $charge->id,
            'value_d' => (string) $payerId,
            ...$this->customer($payerType, $payerId),
        ]);

        if (($response['status'] ?? null) !== 'SUCCESS' || empty($response['GatewayPageURL'])) {
            $session->update(['status' => PaymentSession::FAILED]);

            throw ValidationException::withMessages([
                'payment' => 'Unable to initiate the SSLCommerz session.',
            ]);
        }

        $session->update(['sessionkey' => $response['sessionkey'] ?? null]);

        return ['session' => $session, 'response' => $response];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handleIpn(array $payload): PaymentSession
    {
        $tranId = (string) ($payload['tran_id'] ?? '');
        $session = PaymentSession::withoutGlobalScopes()->where('tran_id', $tranId)->first();

        if ($session === null) {
            throw ValidationException::withMessages(['tran_id' => 'Unknown SSLCommerz transaction.']);
        }

        $status = strtoupper((string) ($payload['status'] ?? ''));

        if ($status !== 'VALID') {
            if ($session->status === PaymentSession::PENDING) {
                $session->update(['status' => $this->mapStatus($status)]);
            }

            return $session;
        }

        $incomingAmount = (float) ($payload['currency_amount'] ?? $payload['amount'] ?? 0);
        $incomingCurrency = strtoupper((string) ($payload['currency_type'] ?? $payload['currency'] ?? 'BDT'));

        $this->assertMatch($session, $incomingAmount, $incomingCurrency);

        $verification = $this->gateway->validate((string) ($payload['val_id'] ?? ''));
        $this->finalize($session, $verification);

        return $session->fresh();
    }

    public function handleRedirect(string $status, string $tranId): void
    {
        $session = PaymentSession::withoutGlobalScopes()->where('tran_id', $tranId)->first();

        if ($session === null || $session->status !== PaymentSession::PENDING) {
            return;
        }

        // Redirects are advisory; a success redirect never marks a session
        // valid because no validation/allocation has happened yet.
        if ($status === 'VALID') {
            return;
        }

        $session->update(['status' => $this->mapStatus(strtoupper($status))]);
    }

    public function reconcilePending(): int
    {
        $reconciled = 0;

        $sessions = PaymentSession::withoutGlobalScopes()
            ->where('status', PaymentSession::PENDING)
            ->whereNotNull('sessionkey')
            ->get();

        foreach ($sessions as $session) {
            $result = $this->gateway->queryBySession((string) $session->sessionkey);

            if (($result['APIConnect'] ?? null) !== 'DONE') {
                continue;
            }

            $status = strtoupper((string) ($result['status'] ?? ''));

            try {
                if (in_array($status, ['VALID', 'VALIDATED'], true)) {
                    $this->finalize($session, $result);
                } elseif (in_array($status, ['FAILED', 'CANCELLED', 'EXPIRED'], true)) {
                    $session->update(['status' => $this->mapStatus($status)]);
                }
            } catch (ValidationException) {
                // A mismatched record stays PENDING for manual review.
                continue;
            }

            $reconciled++;
        }

        return $reconciled;
    }

    /**
     * @return array<string, mixed>
     */
    public function initiateRefund(
        Payment $payment,
        float $amount,
        string $remarks,
        string $actorType,
        ?int $actorId,
    ): PaymentRefund {
        $meta = is_array($payment->meta) ? $payment->meta : [];
        $sslTranId = $meta['ssl_tran_id'] ?? null;
        $bankTranId = $meta['bank_tran_id'] ?? null;

        if (! is_string($sslTranId) || ! is_string($bankTranId)) {
            throw ValidationException::withMessages([
                'payment' => 'This payment was not made through SSLCommerz.',
            ]);
        }

        if ($amount <= 0 || $amount > (float) $payment->amount) {
            throw ValidationException::withMessages([
                'amount' => 'Refund amount must be positive and not exceed the payment.',
            ]);
        }

        $refund = PaymentRefund::create([
            'organization_id' => $payment->organization_id,
            'payment_id' => $payment->id,
            'refund_trans_id' => 'RFD'.strtoupper(Str::random(18)),
            'amount' => $amount,
            'remarks' => $remarks,
            'status' => PaymentRefund::PENDING,
            'requested_by_type' => $actorType,
            'requested_by_id' => $actorId,
        ]);

        $response = $this->gateway->initiateRefund([
            'bank_tran_id' => $bankTranId,
            'refund_trans_id' => $refund->refund_trans_id,
            'refund_amount' => app(Money::class)->format($amount),
            'refund_remarks' => $remarks,
            'refe_id' => (string) $refund->id,
        ]);

        if (($response['APIConnect'] ?? null) !== 'DONE'
            || ! in_array($response['status'] ?? null, ['success', 'processing'], true)) {
            $refund->update(['status' => PaymentRefund::FAILED]);

            throw ValidationException::withMessages([
                'payment' => 'SSLCommerz could not initiate the refund.',
            ]);
        }

        $refund->update([
            'refund_ref_id' => $response['refund_ref_id'] ?? null,
            'status' => PaymentRefund::PROCESSING,
        ]);

        return $refund->fresh();
    }

    public function refreshRefunds(): int
    {
        $refunds = PaymentRefund::withoutGlobalScopes()
            ->whereNotNull('refund_ref_id')
            ->whereNotIn('status', [PaymentRefund::REFUNDED, PaymentRefund::CANCELLED, PaymentRefund::FAILED])
            ->get();

        $applied = 0;

        foreach ($refunds as $refund) {
            $result = $this->gateway->queryRefund((string) $refund->refund_ref_id);

            if (($result['APIConnect'] ?? null) !== 'DONE') {
                continue;
            }

            $status = strtolower((string) ($result['status'] ?? ''));

            if ($status === 'refunded' && $refund->applied_at === null) {
                $this->applyRefund($refund);
                $applied++;
            } elseif (in_array($status, ['processing', 'refunded', 'cancelled'], true)) {
                $refund->update(['status' => $status === 'refunded'
                    ? PaymentRefund::REFUNDED
                    : ($status === 'cancelled' ? PaymentRefund::CANCELLED : PaymentRefund::PROCESSING)]);
            }
        }

        return $applied;
    }

    private function applyRefund(PaymentRefund $refund): void
    {
        DB::transaction(function () use ($refund): void {
            $refund->refresh();

            if ($refund->applied_at !== null) {
                return;
            }

            $payment = $refund->payment;

            if (Payment::withoutGlobalScopes()
                ->where('meta->refund_ref_id', $refund->refund_ref_id)
                ->exists()) {
                $refund->update([
                    'status' => PaymentRefund::REFUNDED,
                    'applied_at' => now(),
                ]);

                return;
            }

            $data = [
                'organization_id' => $payment->organization_id,
                'lease_id' => $payment->lease_id,
                'rent_charge_id' => $payment->rent_charge_id,
                'amount' => $refund->amount,
                'currency' => $payment->currency,
                'method' => $payment->method,
                'status' => PaymentStatus::REFUNDED->value,
                'meta' => [
                    'gateway' => 'sslcommerz',
                    'refund_ref_id' => $refund->refund_ref_id,
                    'refund_trans_id' => $refund->refund_trans_id,
                ],
            ];

            if ($payment->paid_by_tenant_id !== null) {
                $data['paid_by_tenant_id'] = $payment->paid_by_tenant_id;
            } else {
                $data['paid_by_user_id'] = $payment->paid_by_user_id;
            }

            app(AllocatePaymentAction::class)->execute($data);
            $refund->update([
                'status' => PaymentRefund::REFUNDED,
                'applied_at' => now(),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $verification
     */
    private function finalize(PaymentSession $session, array $verification): void
    {
        $status = strtoupper((string) ($verification['status'] ?? ''));

        if (! in_array($status, ['VALID', 'VALIDATED'], true)) {
            $session->update(['status' => PaymentSession::FAILED]);

            return;
        }

        if ((string) ($verification['tran_id'] ?? '') !== $session->tran_id) {
            throw ValidationException::withMessages(['tran_id' => 'SSLCommerz transaction mismatch.']);
        }

        $this->assertMatch(
            $session,
            (float) ($verification['currency_amount'] ?? $verification['amount'] ?? 0),
            strtoupper((string) ($verification['currency_type'] ?? $verification['currency'] ?? 'BDT')),
        );

        $riskLevel = (int) ($verification['risk_level'] ?? 0);
        $shared = [
            'val_id' => $verification['val_id'] ?? null,
            'bank_tran_id' => $verification['bank_tran_id'] ?? null,
        ];

        if ($riskLevel === 1 && config('sslcommerz.risk_hold')) {
            $session->update(['status' => PaymentSession::RISK_HOLD, ...$shared]);

            return;
        }

        if ($session->allocated_at !== null) {
            $session->update(['status' => PaymentSession::VALID, ...$shared]);

            return;
        }

        DB::transaction(function () use ($session, $riskLevel, $shared): void {
            $data = [
                'organization_id' => $session->organization_id,
                'lease_id' => $session->lease_id,
                'rent_charge_id' => $session->rent_charge_id,
                'amount' => $session->amount,
                'currency' => $session->currency,
                'method' => $session->method,
                'status' => PaymentStatus::SUCCEEDED->value,
                'meta' => [
                    'gateway' => 'sslcommerz',
                    'ssl_tran_id' => $session->tran_id,
                    'val_id' => $shared['val_id'],
                    'bank_tran_id' => $shared['bank_tran_id'],
                    'risk_level' => $riskLevel,
                ],
            ];

            if ($session->payer_type === 'tenant') {
                $data['paid_by_tenant_id'] = $session->payer_id;
            } else {
                $data['paid_by_user_id'] = $session->payer_id;
            }

            app(AllocatePaymentAction::class)->execute($data);
            $session->update([
                'status' => PaymentSession::VALID,
                'allocated_at' => now(),
                ...$shared,
            ]);
        });
    }

    private function assertMatch(PaymentSession $session, float $amount, string $currency): void
    {
        if (abs($amount - (float) $session->amount) > 0.01 || $currency !== $session->currency) {
            throw ValidationException::withMessages([
                'amount' => 'SSLCommerz amount or currency does not match the local session.',
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    private function customer(string $type, int $id): array
    {
        $payer = $type === 'tenant'
            ? Tenant::findOrFail($id)
            : User::withoutGlobalScopes()->findOrFail($id);

        return [
            'cus_name' => (string) $payer->name,
            'cus_email' => (string) $payer->email,
            'cus_phone' => (string) ($payer->phone ?: '01700000000'),
            'cus_add1' => 'N/A',
            'cus_add2' => 'N/A',
            'cus_city' => 'Dhaka',
            'cus_state' => 'Dhaka',
            'cus_postcode' => '1000',
            'cus_country' => 'Bangladesh',
        ];
    }

    private function mapStatus(string $status): string
    {
        return match ($status) {
            'VALID' => PaymentSession::VALID,
            'CANCELLED' => PaymentSession::CANCELLED,
            'EXPIRED' => PaymentSession::EXPIRED,
            'UNATTEMPTED' => PaymentSession::UNATTEMPTED,
            default => PaymentSession::FAILED,
        };
    }

    private function newTranId(): string
    {
        do {
            $tranId = 'SSL'.strtoupper(Str::random(20));
        } while (PaymentSession::withoutGlobalScopes()->where('tran_id', $tranId)->exists());

        return $tranId;
    }
}
