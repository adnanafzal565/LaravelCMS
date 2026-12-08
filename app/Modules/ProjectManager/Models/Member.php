<?php

namespace App\Modules\ProjectManager\Models;

class Member extends Model
{
    protected static $table = "project_manager_members";

    const ROLES = ["manager", "developer", "team_member", "client"];

    public static function findByUser($user_id)
    {
        return static::query()->where("user_id", $user_id)->first();
    }
}
