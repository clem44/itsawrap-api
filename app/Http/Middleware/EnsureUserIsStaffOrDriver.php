<?php

namespace App\Http\Middleware;

use App\Models\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsStaffOrDriver
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->user()?->role_id, [Role::ADMIN_ID, Role::STAFF_ID, Role::DRIVER_ID], true)) {
            return response()->json(['message' => 'Unauthorized. Staff or driver access required.'], 403);
        }

        return $next($request);
    }
}
