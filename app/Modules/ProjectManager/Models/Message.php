<?php

namespace App\Modules\ProjectManager\Models;

class Message extends Model
{
    protected static $table = "project_manager_messages";

    // private messages sent to the user that are still unread
    public static function unreadForUser($user_id)
    {
        return static::query()
            ->where("receiver_id", $user_id)
            ->whereNull("read_at");
    }
}
