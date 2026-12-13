<?php

namespace App\Support;

class CustomerProfileFields
{
    public const KEYS = [
        'phone', 'gender', 'address', 'city', 'state', 'zip_code',
        'latitude', 'longitude', 'country', 'dob',
    ];

    public static function rules(): array
    {
        return [
            'phone' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'country' => ['nullable', 'string', 'max:255'],
            'dob' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }
}
