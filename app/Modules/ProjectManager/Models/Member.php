<?php

namespace App\Modules\ProjectManager\Models;

use DB;

class Member extends Model
{
    protected static $table = "project_manager_members";

    const ROLES = ["manager", "developer", "team_member", "client"];

    public static function findByUser($user_id)
    {
        return static::query()->where("user_id", $user_id)->first();
    }

    public static function managerCount()
    {
        return static::query()->where("role", "manager")->count();
    }

    // every member together with the name and email from the users table
    public static function allWithUsers()
    {
        return DB::table(static::$table . " as m")
            ->join("users as u", "u.id", "=", "m.user_id")
            ->whereNull("u.deleted_at")
            ->orderBy("u.name")
            ->select("m.user_id", "u.name", "u.email", "m.role", "m.company", "m.phone", "m.created_at")
            ->get();
    }
}
