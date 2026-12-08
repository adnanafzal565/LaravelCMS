<?php

namespace App\Modules\ProjectManager\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Member extends Model
{
    protected $table = "project_manager_members";

    protected $fillable = ["user_id", "role", "company", "phone"];

    const ROLES = ["manager", "developer", "team_member", "client"];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // projects this member is part of (the pivot stores users.id, not members.id)
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(
            Project::class, "project_manager_project_members",
            "user_id", "project_id", "user_id", "id"
        );
    }

    // tasks assigned to this member
    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(
            Task::class, "project_manager_task_assignees",
            "user_id", "task_id", "user_id", "id"
        );
    }

    public function isManager(): bool
    {
        return $this->role === "manager";
    }

    public static function forUser($user_id): ?self
    {
        return static::where("user_id", $user_id)->first();
    }

    public static function managerCount(): int
    {
        return static::where("role", "manager")->count();
    }
}
