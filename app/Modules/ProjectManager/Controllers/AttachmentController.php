<?php

namespace App\Modules\ProjectManager\Controllers;

use App\Modules\ProjectManager\Models\Message;
use App\Modules\ProjectManager\Models\MessageAttachment;
use App\Modules\ProjectManager\Models\Project;
use App\Modules\ProjectManager\Services\AttachmentService;

// Files are in private storage, so they cannot be opened by a URL.
// The browser asks for them here with its login token (see pm_download_attachment() in app.js).
class AttachmentController extends ModuleController
{
    public function download($id)
    {
        $attachment = MessageAttachment::with("message")->find($id);

        if (!$attachment || !$this->can_open($attachment->message))
        {
            abort(404);
        }

        $disk = AttachmentService::disk();

        if (!$disk->exists($attachment->path))
        {
            abort(404);
        }

        // "attachment" makes the browser save the file instead of showing it,
        // "nosniff" stops it from guessing a different (dangerous) type
        return $disk->download($attachment->path, $attachment->original_name, [
            "X-Content-Type-Options" => "nosniff",
        ]);
    }

    // private chat: only the two people in it. Task chat: anyone who can see the project.
    private function can_open(Message $message): bool
    {
        $user_id = (int) $this->member()->user_id;

        if ($message->task_id)
        {
            return Project::visibleTo($this->member())
                ->whereHas("tasks", fn ($query) => $query->whereKey($message->task_id))
                ->exists();
        }

        return in_array($user_id, [(int) $message->sender_id, (int) $message->receiver_id], true);
    }
}