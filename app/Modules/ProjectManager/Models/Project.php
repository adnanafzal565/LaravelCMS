<?php

namespace App\Modules\ProjectManager\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $table = "project_manager_projects";

    protected $fillable = [
        "name", "description", "client_id", "status",
        "start_date", "due_date", "created_by",
    ];

    const STATUSES = ["active", "on_hold", "completed"];

    protected function casts(): array
    {
        return [
            "start_date" => "date:Y-m-d",
            "due_date" => "date:Y-m-d",
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, "client_id");
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }

    // the team working on the project
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class, "project_manager_project_members", "project_id", "user_id"
        )->withTimestamps();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    // May this member add, edit and move the tasks of this project?
    // Managers always can; developers and team members only on projects they belong to.
    public function canEditTasks(Member $member): bool
    {
        if ($member->isManager())
        {
            return true;
        }

        return $member->role !== "client"
            && $this->members()->where("users.id", $member->user_id)->exists();
    }

    // Managers see every project. Everyone else sees the projects they
    // created, are the client of, or are a team member of.
    public function scopeVisibleTo(Builder $query, Member $member): Builder
    {
        if ($member->isManager())
        {
            return $query;
        }

        return $query->where(function (Builder $query) use ($member) {
            $query->where("created_by", $member->user_id)
                ->orWhere("client_id", $member->user_id)
                ->orWhereHas("members", fn (Builder $members) => $members->where("users.id", $member->user_id));
        });
    }
}
