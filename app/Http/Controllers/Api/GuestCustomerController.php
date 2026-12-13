<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Guest\StoreGuestCustomerRequest;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class GuestCustomerController extends Controller
{
    #[OA\Post(
        path: '/guest/customers',
        summary: 'Create a guest checkout customer',
        tags: ['Guest', 'Customers'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name'],
            properties: [
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'firstname', type: 'string', nullable: true),
                new OA\Property(property: 'lastname', type: 'string', nullable: true),
                new OA\Property(property: 'phone', type: 'string', nullable: true),
                new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true),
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
        )),
        responses: [
            new OA\Response(response: 201, description: 'Guest customer created', content: new OA\JsonContent(ref: '#/components/schemas/Customer')),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 429, description: 'Rate limit exceeded'),
        ]
    )]
    public function store(StoreGuestCustomerRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $customer = Customer::query()->create($validated + ['source' => 'guest-web']);

        return response()->json($customer, 201);
    }
}
