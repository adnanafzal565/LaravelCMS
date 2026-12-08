<?php

namespace App\Modules\ProjectManager\Controllers;

use App\Http\Controllers\Controller;

// Shared helpers for every controller of this module.
abstract class ModuleController extends Controller
{
    // the logged-in user's row from project_manager_members (set by EnsureMember)
    protected function member()
    {
        return request()->attributes->get("pm_member");
    }

    protected function error($message)
    {
        return response()->json([
            "status" => "error",
            "message" => $message,
        ]);
    }

    // returns an error response for non-managers, or null when allowed:
    //     if ($denied = $this->manager_only()) return $denied;
    protected function manager_only()
    {
        if ($this->member()->role !== "manager")
        {
            return $this->error("Only managers can do this.");
        }

        return null;
    }
}
