<?php

namespace App\Http\Middleware;

use App\Models\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsDriver
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role_id !== Role::DRIVER_ID) {
            return response()->json(['message' => 'Unauthorized. Driver access required.'], 403);
        }

        return $next($request);
    }
}
