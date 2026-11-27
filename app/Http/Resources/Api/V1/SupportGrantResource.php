<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SupportGrant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SupportGrant */
class SupportGrantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var SupportGrant $grant */
        $grant = $this->resource;

        return [
            'id' => $grant->id,
            'platform_admin_id' => $grant->platform_admin_id,
            'organization_id' => $grant->organization_id,
            'lease_id' => $grant->lease_id,
            'expires_at' => $grant->expires_at?->toISOString(),
            'revoked_at' => $grant->revoked_at?->toISOString(),
            'reason' => $grant->reason,
            'is_active' => $grant->isActive(),
        ];
    }
}
