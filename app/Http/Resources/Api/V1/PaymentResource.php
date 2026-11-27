<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payment */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Payment $payment */
        $payment = $this->resource;

        return [
            'id' => $payment->id,
            'lease_id' => $payment->lease_id,
            'rent_charge_id' => $payment->rent_charge_id,
            'amount' => (string) $payment->amount,
            'currency' => $payment->currency,
            'method' => $payment->method,
            'status' => $payment->status,
            'paid_by_user_id' => $payment->paid_by_user_id,
            'paid_by_tenant_id' => $payment->paid_by_tenant_id,
        ];
    }
}
