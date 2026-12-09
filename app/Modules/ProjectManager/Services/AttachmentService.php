<?php

namespace App\Modules\ProjectManager\Services;

use Illuminate\Contracts\Filesystem\Filesystem;

use App\Modules\ProjectManager\Models\Message;
use App\Modules\ProjectManager\Models\MessageAttachment;

use Str;
use Storage;

// Saving, describing and deleting the files attached to chat messages.
// Used by both the private chat and the task chat.
class AttachmentService
{
    // the private disk: storage/app/private
    public static function disk(): Filesystem
    {
        return Storage::disk(config("project_manager.attachments.disk"));
    }

    // validation rules to merge into a controller's Validator::make() rules
    public static function rules(): array
    {
        $config = config("project_manager.attachments");

        return [
            "attachments" => "nullable|array|max:" . $config["max_files"],
            "attachments.*" => "file|max:" . $config["max_size_kb"] . "|mimes:" . implode(",", $config["mimes"]),
        ];
    }

    // Saves the uploaded files of a message as
    //     attachments/{year}/{month}/{date}/{random-name}.{extension}
    // on the private disk. The stored name is random, the name the sender
    // gave the file is only kept in the database.
    public static function store(Message $message, array $files): void
    {
        $folder = "attachments/" . now()->format("Y/m/d");
        $saved_paths = [];

        try
        {
            foreach ($files as $file)
            {
                $name = Str::limit(basename(str_replace("\\", "/", $file->getClientOriginalName())), 200, "");
                $size = $file->getSize();
                $mime_type = $file->getMimeType();

                $path = static::disk()->putFileAs($folder, $file, Str::uuid() . "." . ($file->extension() ?: "bin"));

                if ($path === false)
                {
                    throw new \RuntimeException("The file could not be saved.");
                }

                $saved_paths[] = $path;

                $message->attachments()->create([
                    "original_name" => $name,
                    "path" => $path,
                    "mime_type" => $mime_type,
                    "size" => $size,
                ]);
            }
        }
        catch (\Throwable $exp)
        {
            // do not leave files behind for a message that will not exist
            static::deleteFiles($saved_paths);

            throw $exp;
        }
    }

    // what the browser needs to show and download the attachments of a message
    // (load the "attachments" relation first)
    public static function json(Message $message): array
    {
        return $message->attachments->map(fn (MessageAttachment $attachment) => [
            "id" => $attachment->id,
            "name" => $attachment->original_name,
            "size" => $attachment->size,
            "mime_type" => $attachment->mime_type,
        ])->values()->all();
    }

    // paths of every file attached to the chats of these tasks.
    // Read them BEFORE deleting the tasks: the database removes the rows by
    // itself, but not the files.
    public static function pathsForTasks(array $task_ids): array
    {
        return MessageAttachment::whereHas("message", fn ($query) => $query->whereIn("task_id", $task_ids))
            ->pluck("path")
            ->all();
    }

    public static function deleteFiles(array $paths): void
    {
        if (count($paths) > 0)
        {
            static::disk()->delete($paths);
        }
    }
}