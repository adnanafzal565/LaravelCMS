<?php

namespace App\Modules\ProjectManager\Controllers;

use App\Modules\ProjectManager\Models\Message;
use App\Modules\ProjectManager\Models\Project;
use App\Modules\ProjectManager\Models\Task;

use Validator;

// The chat of a single task (rows of project_manager_messages that have a task_id).
// Everyone who can see the project can read it; only managers and the
// project's team can write in it (clients are read-only).
class TaskChatController extends ModuleController
{
    // The thread of one task.
    //   without after_id: the latest 100 messages (first load)
    //   with after_id:    only messages newer than that id (polling)
    public function messages()
    {
        $task = $this->visible_task(request()->task_id);

        if (!$task)
        {
            return $this->error("Task not found.");
        }

        $query = Message::forTask($task->id)->with("sender:id,name");

        if (request()->filled("after_id"))
        {
            $messages = $query->where("id", ">", (int) request()->after_id)->orderBy("id")->get();
        }
        else
        {
            $messages = $query->latest("id")->limit(100)->get()->reverse()->values();
        }

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "messages" => $messages->map(fn (Message $message) => $this->message_json($message))->values(),
            "can_post" => $task->project->canEditTasks($this->member()),
        ]);
    }

    public function send()
    {
        $validator = Validator::make(request()->all(), [
            "task_id" => "required",
            "body" => "required|string|max:5000",
        ]);

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        $task = $this->visible_task(request()->task_id);

        if (!$task || !$task->project->canEditTasks($this->member()))
        {
            return $this->error("Task not found or you cannot write in its chat.");
        }

        $message = Message::create([
            "sender_id" => $this->member()->user_id,
            "task_id" => $task->id,
            "body" => trim(request()->body),
        ]);

        $message->load("sender:id,name");

        return response()->json([
            "status" => "success",
            "message" => "Message has been sent.",
            "chat_message" => $this->message_json($message),
        ]);
    }

    // a task of a project the logged-in member can see (with its "project" loaded), or null
    private function visible_task($id): ?Task
    {
        $task = Task::find($id);

        if (!$task)
        {
            return null;
        }

        $project = Project::visibleTo($this->member())->find($task->project_id);

        return $project ? $task->setRelation("project", $project) : null;
    }

    private function message_json(Message $message): array
    {
        return [
            "id" => $message->id,
            "sender_id" => $message->sender_id,
            "sender_name" => $message->sender?->name,
            "body" => $message->body,
            "created_at" => $message->created_at,
        ];
    }
}