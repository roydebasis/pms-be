<?php

namespace App\Http\Requests\Api\V1\Platform;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSupportGrantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'platform_admin_id' => ['required', 'exists:platform_admins,id'],
            'organization_id' => ['required', 'exists:organizations,id'],
            'lease_id' => ['nullable', 'exists:leases,id'],
            'expires_at' => ['required', 'date', 'after:now'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
