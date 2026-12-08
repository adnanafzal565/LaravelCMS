<?php

namespace App\Modules\ProjectManager\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

use App\Modules\ProjectManager\Models\Member;

// Runs after auth:sanctum. Only people added as members may use the data routes.
class EnsureMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user_id = auth()->id();
        $member = Member::forUser($user_id);

        // the very first person to open the app becomes its manager
        if (!$member && !Member::exists())
        {
            $member = Member::create(["user_id" => $user_id, "role" => "manager"]);
        }

        if (!$member)
        {
            return response()->json([
                "status" => "error",
                "message" => "You have not been added to this workspace. Ask a manager to invite you.",
            ]);
        }

        // controllers read it with $this->member()
        $request->attributes->set("pm_member", $member);

        return $next($request);
    }
}
