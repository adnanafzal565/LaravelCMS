<?php

namespace App\Modules\ProjectManager\Controllers;

use Illuminate\Validation\Rule;

use App\Modules\ProjectManager\Models\Project;
use App\Modules\ProjectManager\Models\Task;
use App\Modules\ProjectManager\Services\AttachmentService;

use Validator;

class TaskController extends ModuleController
{
    // page shell, everything is loaded by fetch() below
    public function board($id)
    {
        return view("ProjectManager::board", ["project_id" => (int) $id]);
    }

        // page shell for the "Tasks" menu item, the list is loaded by list() below
    public function index()
    {
        return view("ProjectManager::tasks");
    }

    // every task of every project the member can see (newest first)
    public function list()
    {
        $tasks = Task::whereHas("project", fn ($query) => $query->visibleTo($this->member()))
            ->with(["project:id,name", "assignees:id,name"])
            ->withCount("messages")
            ->latest("id")
            ->limit(500)
            ->get()
            ->map(fn (Task $task) => $this->task_json($task));

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "tasks" => $tasks,
            "statuses" => Task::STATUSES,
            "me" => [
                "user_id" => $this->member()->user_id,
                "role" => $this->member()->role,
            ],
        ]);
    }

    public function fetch()
    {
        $project = $this->visible_project(request()->project_id);

        if (!$project)
        {
            return $this->error("Project not found.");
        }

        $project->load(["client:id,name", "members:id,name,email"]);

        $tasks = $project->tasks()
            ->with("assignees:id,name")
            ->withCount("messages")
            ->orderBy("id")
            ->get()
            ->map(fn (Task $task) => $this->task_json($task));

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "project" => [
                "id" => $project->id,
                "name" => $project->name,
                "status" => $project->status,
                "start_date" => $project->start_date?->format("Y-m-d"),
                "due_date" => $project->due_date?->format("Y-m-d"),
                "client" => $project->client ? ["id" => $project->client->id, "name" => $project->client->name] : null,
                "members" => $project->members->map(fn ($user) => ["id" => $user->id, "name" => $user->name, "email" => $user->email])->values(),
            ],
            "tasks" => $tasks,
            "statuses" => Task::STATUSES,
            "priorities" => Task::PRIORITIES,
            "can_edit" => $project->canEditTasks($this->member()),
            "me" => [
                "user_id" => $this->member()->user_id,
                "role" => $this->member()->role,
            ],
        ]);
    }

    public function store()
    {
        $project = $this->visible_project(request()->project_id);

        if (!$project || !$project->canEditTasks($this->member()))
        {
            return $this->error("Project not found or you cannot change its tasks.");
        }

        $validator = Validator::make(request()->all(), $this->rules($project));

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        $task = $project->tasks()->create([
            ...$this->fields(),
            "created_by" => $this->member()->user_id,
        ]);

        $task->assignees()->sync(request()->input("assignee_ids", []));

        return response()->json([
            "status" => "success",
            "message" => "Task has been created.",
        ]);
    }

    public function update()
    {
        $task = $this->editable_task(request()->id);

        if (!$task)
        {
            return $this->error("Task not found or you cannot change it.");
        }

        $validator = Validator::make(request()->all(), $this->rules($task->project));

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        $task->update($this->fields());
        $task->assignees()->sync(request()->input("assignee_ids", []));

        return response()->json([
            "status" => "success",
            "message" => "Task has been updated.",
        ]);
    }

    // moves a task to another column of the board
    public function move()
    {
        $task = $this->editable_task(request()->id);

        if (!$task)
        {
            return $this->error("Task not found or you cannot change it.");
        }

        $validator = Validator::make(request()->all(), [
            "status" => "required|in:" . implode(",", Task::STATUSES),
        ]);

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        $task->update(["status" => request()->status]);

        return response()->json([
            "status" => "success",
            "message" => "Task has been moved.",
        ]);
    }

    public function delete()
    {
        $task = $this->editable_task(request()->id);

        if (!$task)
        {
            return $this->error("Task not found or you cannot change it.");
        }

        $is_creator = (int) $task->created_by === (int) $this->member()->user_id;

        if (!$this->member()->isManager() && !$is_creator)
        {
            return $this->error("Only managers or the person who created the task can delete it.");
        }

        // the chat rows are removed by the database (cascade), the files by us
        $paths = AttachmentService::pathsForTasks([$task->id]);

        $task->delete();

        AttachmentService::deleteFiles($paths);

        return response()->json([
            "status" => "success",
            "message" => "Task has been deleted.",
        ]);
    }

    // a project the logged-in member is allowed to see, or null
    private function visible_project($id): ?Project
    {
        return Project::visibleTo($this->member())->find($id);
    }

    // a task the logged-in member is allowed to change (with its "project" loaded), or null
    private function editable_task($id): ?Task
    {
        $task = Task::find($id);

        if (!$task)
        {
            return null;
        }

        $project = $this->visible_project($task->project_id);

        if (!$project || !$project->canEditTasks($this->member()))
        {
            return null;
        }

        return $task->setRelation("project", $project);
    }

    private function rules(Project $project): array
    {
        return [
            "title" => "required|max:255",
            "description" => "nullable|max:5000",
            "status" => "required|in:" . implode(",", Task::STATUSES),
            "priority" => "required|in:" . implode(",", Task::PRIORITIES),
            "due_date" => "nullable|date",
            "assignee_ids" => "nullable|array",
            // only people who are on this project's team
            "assignee_ids.*" => [Rule::exists("project_manager_project_members", "user_id")->where("project_id", $project->id)],
        ];
    }

    private function fields(): array
    {
        return request()->only(["title", "description", "status", "priority", "due_date"]);
    }

    private function task_json(Task $task): array
    {
        return [
            "id" => $task->id,
            "title" => $task->title,
            "description" => $task->description,
            "status" => $task->status,
            "priority" => $task->priority,
            "due_date" => $task->due_date?->format("Y-m-d"),
            "created_by" => $task->created_by,
            "messages_count" => $task->messages_count ?? 0,
            "project" => $task->relationLoaded("project") ? ["id" => $task->project->id, "name" => $task->project->name] : null,
            "assignees" => $task->assignees->map(fn ($user) => ["id" => $user->id, "name" => $user->name])->values(),
        ];
    }
}