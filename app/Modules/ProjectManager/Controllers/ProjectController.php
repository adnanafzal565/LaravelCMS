<?php

namespace App\Modules\ProjectManager\Controllers;

use Illuminate\Validation\Rule;

use App\Modules\ProjectManager\Models\Member;
use App\Modules\ProjectManager\Models\Project;
use App\Modules\ProjectManager\Services\AttachmentService;

use Validator;

class ProjectController extends ModuleController
{
    // page shell, the data is loaded by fetch() below
    public function index()
    {
        return view("ProjectManager::projects");
    }

    public function fetch()
    {
        $projects = Project::visibleTo($this->member())
            ->with(["client:id,name", "members:id,name,email"])
            ->withCount("tasks")
            ->latest("id")
            ->get()
            ->map(fn (Project $project) => $this->project_json($project));

        // the people a manager can pick in the form
        $people = Member::with("user:id,name,email")->whereHas("user")->get();

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "projects" => $projects,
            "statuses" => Project::STATUSES,
            "options" => [
                "clients" => $this->people_json($people->where("role", "client")),
                "team" => $this->people_json($people->where("role", "!=", "client")),
            ],
            "me" => [
                "user_id" => $this->member()->user_id,
                "role" => $this->member()->role,
            ],
        ]);
    }

    public function store()
    {
        if ($denied = $this->manager_only()) return $denied;

        $validator = Validator::make(request()->all(), $this->rules());

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        $project = Project::create([
            ...$this->fields(),
            "created_by" => $this->member()->user_id,
        ]);

        $project->members()->sync(request()->input("team_ids", []));

        return response()->json([
            "status" => "success",
            "message" => "Project has been created.",
        ]);
    }

    public function update()
    {
        if ($denied = $this->manager_only()) return $denied;

        $validator = Validator::make(request()->all(), $this->rules());

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        $project = Project::find(request()->id);

        if (!$project)
        {
            return $this->error("Project not found.");
        }

        $project->update($this->fields());
        $project->members()->sync(request()->input("team_ids", []));

        return response()->json([
            "status" => "success",
            "message" => "Project has been updated.",
        ]);
    }

    public function delete()
    {
        if ($denied = $this->manager_only()) return $denied;

        $project = Project::find(request()->id);

        if (!$project)
        {
            return $this->error("Project not found.");
        }

        // its tasks and chat rows are removed by the database (cascade), the files by us
        $paths = AttachmentService::pathsForTasks($project->tasks()->pluck("id")->all());

        $project->delete();

        AttachmentService::deleteFiles($paths);

        return response()->json([
            "status" => "success",
            "message" => "Project has been deleted.",
        ]);
    }

    private function rules(): array
    {
        return [
            "name" => "required|max:255",
            "description" => "nullable|max:5000",
            "client_id" => ["nullable", Rule::exists("project_manager_members", "user_id")->where("role", "client")],
            "status" => "required|in:" . implode(",", Project::STATUSES),
            "start_date" => "nullable|date",
            "due_date" => "nullable|date|after_or_equal:start_date",
            "team_ids" => "nullable|array",
            "team_ids.*" => [Rule::exists("project_manager_members", "user_id")->where(fn ($query) => $query->where("role", "!=", "client"))],
        ];
    }

    private function fields(): array
    {
        return request()->only(["name", "description", "client_id", "status", "start_date", "due_date"]);
    }

    private function people_json($members)
    {
        return $members
            ->sortBy(fn (Member $member) => mb_strtolower($member->user->name))
            ->map(fn (Member $member) => ["id" => $member->user_id, "name" => $member->user->name, "email" => $member->user->email])
            ->values();
    }

    private function project_json(Project $project): array
    {
        return [
            "id" => $project->id,
            "name" => $project->name,
            "description" => $project->description,
            "status" => $project->status,
            "start_date" => $project->start_date?->format("Y-m-d"),
            "due_date" => $project->due_date?->format("Y-m-d"),
            "client" => $project->client ? ["id" => $project->client->id, "name" => $project->client->name] : null,
            "members" => $project->members->map(fn ($user) => ["id" => $user->id, "name" => $user->name, "email" => $user->email])->values(),
            "tasks_count" => $project->tasks_count,
        ];
    }
}
