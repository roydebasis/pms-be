<?php

namespace App\Http\Resources\Api\V1;

use App\Models\RenterInvitation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RenterInvitation */
class RenterInvitationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var RenterInvitation $invitation */
        $invitation = $this->resource;

        return [
            'id' => $invitation->id,
            'organization_id' => $invitation->organization_id,
            'organization_renter_id' => $invitation->organization_renter_id,
            'email' => $invitation->email,
            'name' => $this->whenLoaded('profile', fn () => $invitation->profile->name),
            'phone' => $this->whenLoaded('profile', fn () => $invitation->profile->phone),
            'invitation_type' => $invitation->invitation_type->value,
            'status' => $invitation->status->value,
            'expires_at' => $invitation->expires_at?->toISOString(),
            'accepted_at' => $invitation->accepted_at?->toISOString(),
            'created_at' => $invitation->created_at?->toISOString(),
        ];
    }
}
