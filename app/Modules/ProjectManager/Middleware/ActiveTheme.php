<?php

namespace App\Modules\ProjectManager\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActiveTheme
{
    public function handle(Request $request, Closure $next): Response
    {
        // the module's pages exist only while this theme is active
        if (active_theme() !== "project-manager")
        {
            abort(404);
        }

        return $next($request);
    }
}
