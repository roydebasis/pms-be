<?php

namespace App\Http\Resources\Api\V1;

use App\Models\LeaseRentRevision;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LeaseRentRevision */
class LeaseRentRevisionResource extends JsonResource
{
    public function __construct(
        LeaseRentRevision $resource,
        private ?string $oldRent = null,
        private ?string $incrementMode = null,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var LeaseRentRevision $revision */
        $revision = $this->resource;

        return [
            'id' => $revision->id,
            'lease_id' => $revision->lease_id,
            'old_rent' => $this->oldRent,
            'new_rent' => (string) $revision->monthly_rent,
            'monthly_rent' => (string) $revision->monthly_rent,
            'effective_from' => $revision->effective_from?->toDateString(),
            'effective_to' => $revision->effective_to?->toDateString(),
            'increment_mode' => $this->incrementMode,
            'reason' => $revision->reason,
            'created_by_user_id' => $revision->created_by_user_id,
            'created_at' => $revision->created_at?->toISOString(),
        ];
    }
}
