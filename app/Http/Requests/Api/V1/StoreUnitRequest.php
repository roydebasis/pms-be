<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnitRequest extends FormRequest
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
        $propertyId = $this->route('property')?->id;

        return [
            'organization_id' => ['prohibited'],
            'property_id' => ['prohibited'],
            'unit_number' => [
                'required', 'string', 'max:50',
                Rule::unique('units', 'unit_number')->where(fn ($query) => $query->where('property_id', $propertyId)),
            ],
            'type' => ['sometimes', 'in:flat,shop,office,other'],
            'floor' => ['nullable', 'string', 'max:20'],
            'bedrooms' => ['required', 'integer', 'min:0'],
            'bathrooms' => ['required', 'numeric', 'min:0'],
            'square_feet' => ['nullable', 'integer', 'min:0'],
            'base_rent' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:vacant,occupied,under_maintenance,listed'],
        ];
    }
}
