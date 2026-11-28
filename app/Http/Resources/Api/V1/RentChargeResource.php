<?php

namespace App\Http\Resources\Api\V1;

use App\Models\RentCharge;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RentCharge */
class RentChargeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var RentCharge $charge */
        $charge = $this->resource;

        return [
            'id' => $charge->id,
            'lease_id' => $charge->lease_id,
            'period_start' => $charge->period_start?->toDateString(),
            'period_end' => $charge->period_end?->toDateString(),
            'due_date' => $charge->due_date?->toDateString(),
            'amount_due' => (string) $charge->amount_due,
            'amount_paid' => (string) $charge->amount_paid,
            'currency' => $charge->currency,
            'vat_rate' => (string) $charge->vat_rate,
            'vat_amount' => (string) $charge->vat_amount,
            'total_due' => (string) ((float) $charge->amount_due + (float) $charge->vat_amount),
            'late_fee_applied' => (string) $charge->late_fee_applied,
            'status' => $charge->status,
        ];
    }
}
