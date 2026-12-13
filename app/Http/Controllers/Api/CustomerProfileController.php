<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Customer\UpdateCustomerPasswordRequest;
use App\Http\Requests\Api\Customer\UpdateCustomerProfileRequest;
use App\Models\Customer;
use App\Models\User;
use App\Support\CustomerProfileFields;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class CustomerProfileController extends Controller
{
    #[OA\Get(
        path: '/me/profile',
        summary: 'Get the authenticated customer profile',
        tags: ['Customers'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Customer profile', content: new OA\JsonContent(ref: '#/components/schemas/CustomerProfile')),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Customer access required'),
        ]
    )]
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json($this->profile($user, $user->customer()->first()));
    }

    #[OA\Patch(
        path: '/me/profile',
        summary: 'Update the authenticated customer profile',
        tags: ['Customers'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'firstname', type: 'string', example: 'Jordan'),
                    new OA\Property(property: 'lastname', type: 'string', example: 'Baptiste'),
                    new OA\Property(property: 'phone', type: 'string', nullable: true, example: '264-555-0199'),
                    new OA\Property(property: 'gender', type: 'string', nullable: true),
                    new OA\Property(property: 'address', type: 'string', nullable: true),
                    new OA\Property(property: 'city', type: 'string', nullable: true),
                    new OA\Property(property: 'state', type: 'string', nullable: true),
                    new OA\Property(property: 'zip_code', type: 'string', nullable: true),
                    new OA\Property(property: 'latitude', type: 'number', format: 'double', nullable: true),
                    new OA\Property(property: 'longitude', type: 'number', format: 'double', nullable: true),
                    new OA\Property(property: 'country', type: 'string', nullable: true),
                    new OA\Property(property: 'dob', type: 'string', format: 'date', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Profile updated',
                content: new OA\JsonContent(ref: '#/components/schemas/CustomerProfile')
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Customer access required'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function update(UpdateCustomerProfileRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $profile = DB::transaction(function () use ($user, $validated): array {
            $user->update(array_intersect_key($validated, array_flip(['firstname', 'lastname'])));

            $customer = Customer::query()->firstOrNew(['user_id' => $user->id]);
            $customer->fill([
                'name' => trim($user->firstname.' '.$user->lastname),
                'firstname' => $user->firstname,
                'lastname' => $user->lastname,
                'email' => $user->email,
                'source' => $customer->source ?? 'web-customer',
            ] + Arr::only($validated, CustomerProfileFields::KEYS))->save();

            return $this->profile($user, $customer);
        });

        return response()->json($profile);
    }

    private function profile(User $user, ?Customer $customer): array
    {
        $profile = [
            'firstname' => $user->firstname,
            'lastname' => $user->lastname,
        ];

        foreach (CustomerProfileFields::KEYS as $field) {
            $profile[$field] = $field === 'dob'
                ? $customer?->dob?->format('Y-m-d')
                : $customer?->{$field};
        }

        return $profile;
    }

    #[OA\Put(
        path: '/me/password',
        summary: 'Update the authenticated customer password',
        tags: ['Customers'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['current_password', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'current_password', type: 'string', format: 'password'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Password updated',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Password updated successfully.'),
                ])
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Customer access required'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function updatePassword(UpdateCustomerPasswordRequest $request): JsonResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
        ]);

        return response()->json(['message' => 'Password updated successfully.']);
    }
}
