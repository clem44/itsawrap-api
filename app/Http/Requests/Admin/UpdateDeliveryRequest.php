<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'delivery_window_id' => ['required', 'integer', 'exists:delivery_windows,id'],
            'delivery_date' => ['required', 'date'],
            'assigned_driver_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->whereIn('role_id', [Role::STAFF_ID, Role::DRIVER_ID])),
            ],
            'address' => ['required', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'delivery_instructions' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['pending', 'assigned', 'out_for_delivery', 'delivered', 'cancelled'])],
            'order_status_id' => ['required', 'integer', 'exists:statuses,id'],
        ];
    }
}
