<?php

namespace App\Http\Requests\Api\Guest;

use App\Support\CustomerProfileFields;
use Illuminate\Foundation\Http\FormRequest;

class StoreGuestCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'firstname' => ['nullable', 'string', 'max:255'],
            'lastname' => ['nullable', 'string', 'max:255'],
            ...CustomerProfileFields::rules(),
            'email' => ['nullable', 'email:rfc', 'max:255'],
        ];
    }
}
