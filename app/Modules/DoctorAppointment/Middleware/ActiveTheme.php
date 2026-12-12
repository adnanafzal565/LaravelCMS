<?php

namespace App\Modules\DoctorAppointment\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActiveTheme
{
    public function handle(Request $request, Closure $next): Response
    {
        // the module's pages exist only while this theme is active
        if (active_theme() !== "doctor-appointment")
        {
            abort(404);
        }

        return $next($request);
    }
}