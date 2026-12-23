<?php

namespace App\Http\Resources\Api\V1;

use App\Models\RentIncrementProposal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RentIncrementProposal */
class RentIncrementProposalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var RentIncrementProposal $proposal */
        $proposal = $this->resource;

        return [
            'id' => $proposal->id,
            'organization_id' => $proposal->organization_id,
            'lease_id' => $proposal->lease_id,
            'current_rent' => (string) $proposal->current_rent,
            'proposed_rent' => (string) $proposal->proposed_rent,
            'approved_rent' => $proposal->approved_rent === null ? null : (string) $proposal->approved_rent,
            'effective_from' => $proposal->effective_from?->toDateString(),
            'basis' => $proposal->basis,
            'note' => $proposal->note === null ? null : (string) $proposal->note,
            'status' => $proposal->status,
            'reviewed_by_user_id' => $proposal->reviewed_by_user_id,
            'reviewed_at' => $proposal->reviewed_at?->toISOString(),
            'review_note' => $proposal->review_note,
            'created_at' => $proposal->created_at?->toISOString(),
            'updated_at' => $proposal->updated_at?->toISOString(),
        ];
    }
}
