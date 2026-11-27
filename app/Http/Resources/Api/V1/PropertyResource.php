<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Property */
class PropertyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Property $property */
        $property = $this->resource;

        return [
            'id' => $property->id,
            'name' => $property->name,
            'type' => $property->type,
            'address_line_1' => $property->address_line_1,
            'address_line_2' => $property->address_line_2,
            'city' => $property->city,
            'state' => $property->state,
            'postal_code' => $property->postal_code,
            'country' => $property->country,
            'lat' => $property->lat,
            'lng' => $property->lng,
            'owner_id' => $property->owner_id,
            'occupancy_rate' => $property->occupancyRate(),
            'units' => UnitResource::collection($this->whenLoaded('units')),
        ];
    }
}
