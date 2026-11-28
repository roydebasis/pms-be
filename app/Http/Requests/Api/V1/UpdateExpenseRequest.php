<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Expense;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateExpenseRequest extends FormRequest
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
            'property_id' => ['sometimes', 'required', 'exists:properties,id'],
            'category' => ['sometimes', 'required', 'in:'.implode(',', Expense::CATEGORIES)],
            'amount' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'spent_at' => ['sometimes', 'required', 'date'],
            'vendor' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
