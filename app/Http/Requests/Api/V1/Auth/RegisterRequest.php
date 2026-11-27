<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'organization_name' => ['required', 'string', 'max:250', 'unique:organizations,name'],
            'owner_name' => ['required', 'string', 'max:250'],
            'email' => ['required', 'email', 'unique:users,email'],
            'billing_email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)
                ->mixedCase()      // requires at least one uppercase and one lowercase letter
                ->letters()        // requires at least one letter
                ->numbers()         // requires at least one number
                ->symbols()         // requires at least one symbol
                ->uncompromised()],
            'phone' => ['required', 'numeric'],
        ];
    }
}
