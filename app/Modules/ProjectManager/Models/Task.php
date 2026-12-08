<?php

namespace App\Modules\ProjectManager\Models;

use DB;

class Task extends Model
{
    protected static $table = "project_manager_tasks";

    const STATUSES = ["todo", "in_progress", "review", "done"];
    const PRIORITIES = ["low", "medium", "high"];

    // tasks assigned to the user that are not done yet
    public static function openForUser($user_id)
    {
        return static::query()
            ->whereIn("id", DB::table("project_manager_task_assignees")
                ->select("task_id")
                ->where("user_id", $user_id))
            ->where("status", "!=", "done");
    }
}
