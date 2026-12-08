<?php

namespace App\Modules\ProjectManager\Models;

use DB;

class Project extends Model
{
    protected static $table = "project_manager_projects";

    const STATUSES = ["active", "on_hold", "completed"];

    // projects the user created, is the client of, or is a team member of
    public static function forUser($user_id)
    {
        return static::query()
            ->where(function ($query) use ($user_id) {
                $query->where("created_by", $user_id)
                    ->orWhere("client_id", $user_id)
                    ->orWhereIn("id", DB::table("project_manager_project_members")
                        ->select("project_id")
                        ->where("user_id", $user_id));
            });
    }
}
