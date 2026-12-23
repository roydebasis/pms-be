<?php

namespace App\Http\Resources\Api\V1;

use App\Models\LeaseOccupant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LeaseOccupant */
class OccupantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var LeaseOccupant $occupant */
        $occupant = $this->resource;

        return [
            'id' => $occupant->id,
            'lease_id' => $occupant->lease_id,
            'name' => $occupant->name,
            'phone' => $occupant->phone,
            'mobile' => $occupant->mobile,
            'email' => $occupant->email,
            'relationship' => $occupant->relationship,
            'identity_document_type' => $occupant->identity_document_type,
            'identity_document' => $occupant->identityDocumentMetadata(),
            'document' => $occupant->documentMetadata(),
            'date_of_birth' => $occupant->date_of_birth?->toDateString(),
        ];
    }
}
