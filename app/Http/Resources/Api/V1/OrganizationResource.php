<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Organization */
class OrganizationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Organization $organization */
        $organization = $this->resource;

        return [
            'id' => $organization->id,
            'name' => $organization->name,
            'slug' => $organization->slug,
            'billing_email' => $organization->billing_email,
            'display_currency' => $organization->displayCurrency(),
            'settings' => $organization->settings ?? [],
            'subscription_status' => $organization->subscription_status,
            'trial_ends_at' => $organization->trial_ends_at?->toISOString(),
            'created_at' => $organization->created_at?->toISOString(),
        ];
    }
}
