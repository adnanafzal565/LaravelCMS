<?php

namespace App\Modules\ProjectManager\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// One table for both chats: private messages have a receiver_id, task chat messages have a task_id.
class Message extends Model
{
    protected $table = "project_manager_messages";

    protected $fillable = ["sender_id", "receiver_id", "task_id", "body", "read_at"];

    protected function casts(): array
    {
        return [
            "read_at" => "datetime",
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, "sender_id");
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, "receiver_id");
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    // private messages sent to the user that are still unread
    public function scopeUnreadFor(Builder $query, $user_id): Builder
    {
        return $query->where("receiver_id", $user_id)->whereNull("read_at");
    }
}
