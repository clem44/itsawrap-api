<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    #[OA\Post(
        path: '/login',
        summary: 'Authenticate user',
        description: 'Login with a username or email address and password to receive a Bearer token. Supply either username or email.',
        tags: ['Authentication'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['password', 'device_name'],
                properties: [
                    new OA\Property(property: 'username', type: 'string', description: 'Username or email address', example: 'admin'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', description: 'Email address, as an alternative to username', example: 'admin@example.com'),
                    new OA\Property(property: 'password', type: 'string', example: 'admin123'),
                    new OA\Property(property: 'device_name', type: 'string', example: 'Flutter POS App'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful login',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'user', type: 'object'),
                        new OA\Property(property: 'token', type: 'string', example: '1|abc123...'),
                    ]
                )
            ),
            new OA\Response(response: 422, description: 'Invalid credentials'),
        ]
    )]
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required_without:email', 'prohibits:email', 'string'],
            'email' => ['required_without:username', 'prohibits:username', 'email'],
            'password' => 'required|string',
            'device_name' => 'required|string',
        ]);

        if (isset($validated['email'])) {
            $user = User::query()->where('email', $validated['email'])->first();
            $credentialField = 'email';
        } else {
            $user = User::query()->where('username', $validated['username'])->first();
            if ($user === null && filter_var($validated['username'], FILTER_VALIDATE_EMAIL)) {
                $user = User::query()->where('email', $validated['username'])->first();
            }
            $credentialField = 'username';
        }

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                $credentialField => ['The provided credentials are incorrect.'],
            ]);
        }

        $user->update(['last_login' => now()]);

        return response()->json([
            'user' => $user,
            'token' => $user->createToken($validated['device_name'])->plainTextToken,
        ]);
    }

    #[OA\Post(
        path: '/logout',
        summary: 'Logout user',
        description: 'Revoke the current access token',
        tags: ['Authentication'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successfully logged out',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Logged out successfully'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    #[OA\Get(
        path: '/user',
        summary: 'Get authenticated user',
        description: 'Returns the currently authenticated user',
        tags: ['Authentication'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Current user data',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'integer', example: 1),
                        new OA\Property(property: 'firstname', type: 'string', example: 'John'),
                        new OA\Property(property: 'lastname', type: 'string', example: 'Doe'),
                        new OA\Property(property: 'username', type: 'string', example: 'admin'),
                        new OA\Property(property: 'email', type: 'string', example: 'admin@example.com'),
                        new OA\Property(property: 'role_id', type: 'integer', example: 1),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    public function user(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }
}
