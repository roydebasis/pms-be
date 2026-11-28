<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitRequest extends FormRequest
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
        $unit = $this->route('unit');

        return [
            'organization_id' => ['prohibited'],
            'property_id' => ['prohibited'],
            'unit_number' => [
                'sometimes', 'required', 'string', 'max:50',
                Rule::unique('units', 'unit_number')
                    ->where(fn ($query) => $query->where('property_id', $unit?->property_id))
                    ->ignore($unit?->id),
            ],
            'type' => ['sometimes', 'required', 'in:flat,shop,office,other'],
            'floor' => ['nullable', 'string', 'max:20'],
            'bedrooms' => ['sometimes', 'required', 'integer', 'min:0'],
            'bathrooms' => ['sometimes', 'required', 'numeric', 'min:0'],
            'square_feet' => ['nullable', 'integer', 'min:0'],
            'base_rent' => ['sometimes', 'required', 'numeric', 'min:0'],
            'status' => ['sometimes', 'required', 'in:vacant,occupied,under_maintenance,listed'],
        ];
    }
}
