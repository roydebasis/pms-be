<?php

namespace App\Http\Resources\Api\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'status' => $user->statusValue(),
            'email_verified_at' => $user->email_verified_at?->toISOString(),
            'organizations' => $this->whenLoaded('organizations', fn () => $user->organizations
                ->map(fn ($organization): array => [
                    'id' => $organization->id,
                    'name' => $organization->name,
                    'slug' => $organization->slug,
                ])->all()),
            'roles' => $this->whenLoaded('roles', fn () => $user->roles
                ->map(fn ($role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                ])->all()),
        ];
    }
}
