<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLeaseRequest extends FormRequest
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
            'unit_id' => ['required', 'exists:units,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'monthly_rent' => ['required', 'numeric', 'min:0'],
            'security_deposit' => ['nullable', 'numeric', 'min:0'],
            'rent_due_day' => ['required', 'integer', 'min:1', 'max:31'],
            'late_fee_grace_days' => ['nullable', 'integer', 'min:0'],
            'late_fee_type' => ['nullable', 'in:flat,percentage'],
            'late_fee_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:draft,active,renewal_pending,expired,terminated'],
            'signed_at' => ['nullable', 'date'],
            'document_path' => ['nullable', 'string', 'max:255'],
            'rent_increment_mode' => ['nullable', 'in:auto,manual_approval,none'],
            'rent_increment_percent' => ['nullable', 'numeric', 'min:0'],
            'rent_increment_flat_amount' => ['nullable', 'numeric', 'min:0'],
            'rent_increment_frequency_months' => ['nullable', 'integer', 'min:1'],
            'next_increment_due_date' => ['nullable', 'date'],
            'tenants' => ['nullable', 'array'],
            'tenants.*.tenant_id' => ['required_with:tenants', 'exists:tenants,id'],
            'tenants.*.is_primary' => ['required_with:tenants', 'boolean'],
        ];
    }
}
