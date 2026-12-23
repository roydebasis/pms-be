<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Sanctum\PersonalAccessToken;

/** @mixin PersonalAccessToken */
class PersonalAccessTokenCreatedResource extends JsonResource
{
    public function __construct(PersonalAccessToken $token, private string $plainTextToken)
    {
        parent::__construct($token);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var PersonalAccessToken $token */
        $token = $this->resource;

        return [
            'id' => $token->id,
            'name' => $token->name,
            'abilities' => is_array($token->abilities) ? array_values($token->abilities) : [],
            'active_organization_id' => $token->active_organization_id === null
                ? null
                : (int) $token->active_organization_id,
            'last_used_at' => $token->last_used_at?->toISOString(),
            'expires_at' => $token->expires_at?->toISOString(),
            'created_at' => $token->created_at?->toISOString(),
            'token' => (string) $this->plainTextToken,
        ];
    }
}
