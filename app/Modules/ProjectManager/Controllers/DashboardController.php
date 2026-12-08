<?php

namespace App\Modules\ProjectManager\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ProjectManager\Models\Member;
use App\Modules\ProjectManager\Models\Project;
use App\Modules\ProjectManager\Models\Task;
use App\Modules\ProjectManager\Models\Message;

class DashboardController extends Controller
{
    // page shell, the numbers are loaded by stats() below
    public function index()
    {
        return view("ProjectManager::dashboard");
    }

    public function stats()
    {
        $user_id = auth()->id();

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "stats" => [
                "projects" => Project::forUser($user_id)->count(),
                "open_tasks" => Task::openForUser($user_id)->count(),
                "unread_messages" => Message::unreadForUser($user_id)->count(),
                "members" => Member::query()->count(),
            ],
        ]);
    }
}
