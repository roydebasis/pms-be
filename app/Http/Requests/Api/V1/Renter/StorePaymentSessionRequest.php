<?php

namespace App\Http\Requests\Api\V1\Renter;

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
            'paid_by_user_id' => ['prohibited'],
            'paid_by_tenant_id' => ['prohibited'],
            'lease_id' => ['required', 'exists:leases,id'],
            'rent_charge_id' => ['nullable', 'exists:rent_charges,id'],
            'amount' => ['required', 'numeric', 'min:10', 'max:500000'],
            'currency' => ['sometimes', 'in:BDT'],
            'method' => ['required', 'in:sslcommerz,bkash,nagad,bank_transfer'],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
