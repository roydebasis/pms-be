<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Unit */
class UnitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Unit $unit */
        $unit = $this->resource;

        return [
            'id' => $unit->id,
            'property_id' => $unit->property_id,
            'unit_number' => $unit->unit_number,
            'type' => $unit->type?->value,
            'floor' => $unit->floor,
            'bedrooms' => $unit->bedrooms,
            'bathrooms' => $unit->bathrooms,
            'square_feet' => $unit->square_feet,
            'base_rent' => (string) $unit->base_rent,
            'status' => $unit->status,
            'vacant_since' => $unit->vacant_since?->toISOString(),
            'vacancy_duration_days' => $unit->vacancyDurationDays(),
        ];
    }
}
