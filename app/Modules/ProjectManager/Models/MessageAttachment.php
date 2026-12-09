<?php

namespace App\Modules\ProjectManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageAttachment extends Model
{
    protected $table = "project_manager_message_attachments";

    protected $fillable = ["message_id", "original_name", "path", "mime_type", "size"];

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}