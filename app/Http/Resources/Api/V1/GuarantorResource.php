<?php

namespace App\Http\Resources\Api\V1;

use App\Models\LeaseGuarantor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LeaseGuarantor */
class GuarantorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var LeaseGuarantor $guarantor */
        $guarantor = $this->resource;

        return [
            'id' => $guarantor->id,
            'lease_id' => $guarantor->lease_id,
            'name' => $guarantor->name,
            'email' => $guarantor->email,
            'phone' => $guarantor->phone,
            'portal_access' => (bool) $guarantor->portal_access,
        ];
    }
}
