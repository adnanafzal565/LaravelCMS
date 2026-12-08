<?php

namespace App\Modules\ProjectManager\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $table = "project_manager_tasks";

    protected $fillable = [
        "project_id", "title", "description", "status",
        "priority", "due_date", "created_by",
    ];

    const STATUSES = ["todo", "in_progress", "review", "done"];
    const PRIORITIES = ["low", "medium", "high"];

    protected function casts(): array
    {
        return [
            "due_date" => "date:Y-m-d",
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class, "project_manager_task_assignees", "task_id", "user_id"
        )->withTimestamps();
    }

    // the chat of this task
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    // tasks assigned to the user that are not done yet
    public function scopeOpenFor(Builder $query, $user_id): Builder
    {
        return $query->where("status", "!=", "done")
            ->whereHas("assignees", fn (Builder $assignees) => $assignees->where("users.id", $user_id));
    }
}
