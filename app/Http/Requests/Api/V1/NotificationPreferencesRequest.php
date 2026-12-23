<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class NotificationPreferencesRequest extends FormRequest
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
            'channels' => ['sometimes', 'array:email,sms,push'],
            'channels.email' => ['sometimes', 'boolean'],
            'channels.sms' => ['sometimes', 'boolean'],
            'channels.push' => ['sometimes', 'boolean'],
            'categories' => ['sometimes', 'array:rent_due,maintenance_updates,announcements'],
            'categories.rent_due' => ['sometimes', 'boolean'],
            'categories.maintenance_updates' => ['sometimes', 'boolean'],
            'categories.announcements' => ['sometimes', 'boolean'],
        ];
    }
}
