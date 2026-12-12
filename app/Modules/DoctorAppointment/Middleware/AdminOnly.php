<?php

namespace App\Modules\DoctorAppointment\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// For the data routes of this module's own admin panel (runs after auth:sanctum).
// The pages themselves are only shells: the data, and every action, is protected here.
class AdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        // is_admin(): the site's "admin" and "super_admin" users
        if (!auth()->user()?->is_admin())
        {
            return response()->json([
                "status" => "error",
                "message" => "Only the administrator can do this.",
            ]);
        }

        return $next($request);
    }
}