<?php

namespace App\Modules\ProjectManager\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function attachments(): HasMany
    {
        return $this->hasMany(MessageAttachment::class);
    }

    // the chat of one task
    public function scopeForTask(Builder $query, $task_id): Builder
    {
        return $query->where("task_id", $task_id);
    }

    // private (one-to-one) messages only; task chat messages have a task_id
    public function scopeDirect(Builder $query): Builder
    {
        return $query->whereNull("task_id")->whereNotNull("receiver_id");
    }

    // every private message the user sent or received
    public function scopeInvolving(Builder $query, $user_id): Builder
    {
        return $query->direct()->where(function (Builder $query) use ($user_id) {
            $query->where("sender_id", $user_id)->orWhere("receiver_id", $user_id);
        });
    }

    // the private conversation between two users, in both directions
    public function scopeBetween(Builder $query, $user_a, $user_b): Builder
    {
        return $query->direct()->where(function (Builder $query) use ($user_a, $user_b) {
            $query->where(fn (Builder $q) => $q->where("sender_id", $user_a)->where("receiver_id", $user_b))
                ->orWhere(fn (Builder $q) => $q->where("sender_id", $user_b)->where("receiver_id", $user_a));
        });
    }

    // private messages sent to the user that are still unread
    public function scopeUnreadFor(Builder $query, $user_id): Builder
    {
        return $query->where("receiver_id", $user_id)->whereNull("read_at");
    }
}
