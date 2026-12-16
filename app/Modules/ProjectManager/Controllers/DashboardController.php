<?php

namespace App\Modules\ProjectManager\Controllers;

use Carbon\Carbon;

use App\Modules\ProjectManager\Models\Member;
use App\Modules\ProjectManager\Models\Message;
use App\Modules\ProjectManager\Models\Project;
use App\Modules\ProjectManager\Models\Task;
use App\Modules\ProjectManager\Services\Series;

class DashboardController extends ModuleController
{
    // page shell, the numbers are loaded by stats() below
    public function index()
    {
        return view("ProjectManager::dashboard");
    }

    // Everything the dashboard shows, for one period ("days": 7, 30 or 90).
    // Managers see all projects, everyone else the projects they belong to (Project::visibleTo).
    public function stats()
    {
        $member = $this->member();
        $user_id = $member->user_id;

        $days = in_array((int) request()->days, [7, 30, 90], true) ? (int) request()->days : 30;

        // the period ends today, the one before it has the same length
        $today = Carbon::today();
        $start = $today->copy()->subDays($days - 1);
        $previous_start = $start->copy()->subDays($days);

        // a fresh query on every task of every project this member can see
        $visible_tasks = fn () => Task::whereHas("project", fn ($query) => $query->visibleTo($member));

        // tasks completed per day between two moments: ["2026-12-03" => 4, ...]
        $completed_per_day = fn (Carbon $from, Carbon $until) => $visible_tasks()
            ->whereNotNull("completed_at")
            ->where("completed_at", ">=", $from)
            ->where("completed_at", "<", $until)
            ->selectRaw("DATE(completed_at) as day, COUNT(*) as total")
            ->groupByRaw("DATE(completed_at)")
            ->pluck("total", "day")
            ->all();

        $current = Series::daily($completed_per_day($start, $today->copy()->addDay()), $start->toDateString(), $days);
        $previous = Series::daily($completed_per_day($previous_start, $start), $previous_start->toDateString(), $days);

        // every status is there, also the ones nobody uses yet
        $by_status = array_fill_keys(Task::STATUSES, 0);

        foreach ($visible_tasks()->selectRaw("status, COUNT(*) as total")->groupBy("status")->pluck("total", "status") as $status => $total)
        {
            $by_status[$status] = (int) $total;
        }

        // not finished, due within two weeks (or already late), the closest deadline first
        $upcoming = $visible_tasks()
            ->where("status", "!=", "done")
            ->whereNotNull("due_date")
            ->where("due_date", "<=", $today->copy()->addDays(14)->toDateString())
            ->with(["project:id,name", "assignees:id,name"])
            ->orderBy("due_date")
            ->limit(6)
            ->get()
            ->map(fn (Task $task) => [
                "id" => $task->id,
                "title" => $task->title,
                "due_date" => $task->due_date->format("Y-m-d"),
                "project" => ["id" => $task->project->id, "name" => $task->project->name],
                "assignees" => $task->assignees->pluck("name")->values(),
            ]);

        $projects = Project::visibleTo($member)
            ->with("client:id,name")
            ->withCount(["tasks", "tasks as done_tasks_count" => fn ($query) => $query->where("status", "done")])
            ->latest("id")
            ->limit(5)
            ->get()
            ->map(fn (Project $project) => [
                "id" => $project->id,
                "name" => $project->name,
                "status" => $project->status,
                "client" => $project->client?->name,
                "due_date" => $project->due_date?->format("Y-m-d"),
                "tasks_count" => $project->tasks_count,
                "done_tasks_count" => $project->done_tasks_count,
                "progress" => $project->tasks_count > 0 ? (int) round($project->done_tasks_count / $project->tasks_count * 100) : 0,
            ]);

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "days" => $days,
            "stats" => [
                "projects_total" => Project::visibleTo($member)->count(),
                "projects_active" => Project::visibleTo($member)->where("status", "active")->count(),
                "open_tasks" => Task::openFor($user_id)->count(),
                "overdue_tasks" => Task::openFor($user_id)->whereNotNull("due_date")->where("due_date", "<", $today->toDateString())->count(),
                "unread_messages" => Message::unreadFor($user_id)->count(),
                "members" => Member::count(),
            ],
            "completed" => [
                "labels" => Series::labels($start->toDateString(), $days),
                "previous_labels" => Series::labels($previous_start->toDateString(), $days),
                "current" => $current,
                "previous" => $previous,
                "total" => array_sum($current),
                "previous_total" => array_sum($previous),
                "delta" => Series::delta(array_sum($current), array_sum($previous)),
            ],
            "by_status" => $by_status,
            "upcoming" => $upcoming,
            "projects" => $projects,
        ]);
    }
}