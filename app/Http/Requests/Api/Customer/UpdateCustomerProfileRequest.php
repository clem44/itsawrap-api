<?php

namespace App\Http\Requests\Api\Customer;

use App\Support\CustomerProfileFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateCustomerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'firstname' => ['sometimes', 'required', 'string', 'max:255'],
            'lastname' => ['sometimes', 'required', 'string', 'max:255'],
            ...CustomerProfileFields::rules(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $input = $this->all();

            foreach (['firstname', 'lastname', ...CustomerProfileFields::KEYS] as $field) {
                if (array_key_exists($field, $input)) {
                    return;
                }
            }

            $validator->errors()->add('profile', 'At least one profile field must be provided.');
        });
    }
}
