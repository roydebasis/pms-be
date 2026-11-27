<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Lease;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Lease */
class RenterLeaseResource extends JsonResource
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
            'unit_number' => $lease->unit?->unit_number,
            'property_name' => $lease->unit?->property?->name,
            'start_date' => $lease->start_date?->toDateString(),
            'end_date' => $lease->end_date?->toDateString(),
            'monthly_rent' => (string) $lease->monthly_rent,
            'status' => $lease->status,
            'my_role' => $this->whenLoaded('pivot', fn () => $lease->pivot?->renter_role?->value),
        ];
    }
}
