<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\LeaseRenterRole;
use App\Models\Lease;
use App\Models\LeaseRenter;
use App\Models\OrganizationRenter;
use App\Models\Payment;
use App\Models\RentCharge;
use App\Models\Tenant;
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
            'lease' => $this->whenLoaded('lease', fn (): array => [
                'id' => $charge->lease->id,
                'status' => $charge->lease->status,
            ]),
            'unit' => $this->when(
                $charge->relationLoaded('lease') && $charge->lease->relationLoaded('unit'),
                fn (): array => [
                    'id' => $charge->lease->unit->id,
                    'unit_number' => $charge->lease->unit->unit_number,
                    'property_id' => $charge->lease->unit->property_id,
                ],
            ),
            'property' => $this->when(
                $charge->relationLoaded('lease')
                    && $charge->lease->relationLoaded('unit')
                    && $charge->lease->unit->relationLoaded('property'),
                fn (): array => [
                    'id' => $charge->lease->unit->property->id,
                    'name' => $charge->lease->unit->property->name,
                ],
            ),
            'tenant' => $this->whenLoaded('lease', fn (): ?array => $this->tenantPayload($charge->lease)),
            'payment' => $this->whenLoaded('payments', fn (): ?array => $this->paymentPayload($charge->payments->first())),
        ];
    }

    private function tenantPayload(Lease $lease): ?array
    {
        if ($lease->relationLoaded('tenants')) {
            /** @var Tenant|null $tenant */
            $tenant = $lease->tenants->firstWhere('pivot.is_primary', true) ?? $lease->tenants->first();

            if ($tenant !== null) {
                return [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'email' => $tenant->email,
                    'phone' => $tenant->phone,
                ];
            }
        }

        if ($lease->relationLoaded('renters')) {
            /** @var LeaseRenter|null $membership */
            $membership = $lease->renters->firstWhere('renter_role', LeaseRenterRole::PRIMARY)
                ?? $lease->renters->first();
            /** @var OrganizationRenter|null $profile */
            $profile = $membership?->profile;

            if ($profile !== null) {
                return [
                    'id' => $profile->tenant_id ?? $profile->id,
                    'name' => $profile->name,
                    'email' => $profile->email,
                    'phone' => $profile->phone,
                ];
            }
        }

        return null;
    }

    private function paymentPayload(?Payment $payment): ?array
    {
        if ($payment === null) {
            return null;
        }

        return [
            'id' => $payment->id,
            'amount' => (string) $payment->amount,
            'currency' => $payment->currency,
            'status' => $payment->status,
            'paid_at' => $payment->created_at?->toISOString(),
        ];
    }
}
