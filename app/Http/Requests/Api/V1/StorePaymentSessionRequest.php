<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentSessionRequest extends FormRequest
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
            'organization_id' => ['prohibited'],
            'lease_id' => ['required', 'exists:leases,id'],
            'rent_charge_id' => ['nullable', 'exists:rent_charges,id'],
            'amount' => ['required', 'numeric', 'min:10', 'max:500000'],
            'currency' => ['sometimes', 'in:BDT'],
            'method' => ['required', 'in:sslcommerz,bkash,nagad,bank_transfer'],
            'paid_by_user_id' => ['required_without:paid_by_tenant_id', 'exists:users,id'],
            'paid_by_tenant_id' => ['required_without:paid_by_user_id', 'exists:tenants,id'],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
