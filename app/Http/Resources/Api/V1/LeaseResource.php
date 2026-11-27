<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Lease;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Lease */
class LeaseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Lease $lease */
        $lease = $this->resource;

        return [
            'id' => $lease->id,
            'unit_id' => $lease->unit_id,
            'start_date' => $lease->start_date?->toDateString(),
            'end_date' => $lease->end_date?->toDateString(),
            'monthly_rent' => (string) $lease->monthly_rent,
            'security_deposit' => (string) $lease->security_deposit,
            'rent_due_day' => $lease->rent_due_day,
            'late_fee_grace_days' => $lease->late_fee_grace_days,
            'late_fee_type' => $lease->late_fee_type,
            'late_fee_amount' => (string) $lease->late_fee_amount,
            'status' => $lease->status,
            'signed_at' => $lease->signed_at?->toISOString(),
            'rent_increment_mode' => $lease->rent_increment_mode,
            'rent_increment_percent' => $lease->rent_increment_percent,
            'rent_increment_flat_amount' => $lease->rent_increment_flat_amount,
            'rent_increment_frequency_months' => $lease->rent_increment_frequency_months,
            'next_increment_due_date' => $lease->next_increment_due_date?->toDateString(),
            'unit' => $this->whenLoaded('unit', fn () => [
                'id' => $lease->unit->id,
                'unit_number' => $lease->unit->unit_number,
                'property_id' => $lease->unit->property_id,
            ]),
            'tenants' => $this->whenLoaded('tenants', fn () => $lease->tenants->map(fn ($tenant): array => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'email' => $tenant->email,
                'is_primary' => (bool) $tenant->pivot->is_primary,
            ])->all()),
        ];
    }
}
