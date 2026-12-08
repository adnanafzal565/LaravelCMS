<?php

namespace App\Modules\ProjectManager\Controllers;

use App\Modules\ProjectManager\Models\Member;
use App\Modules\ProjectManager\Models\Message;
use App\Modules\ProjectManager\Models\Project;
use App\Modules\ProjectManager\Models\Task;

class DashboardController extends ModuleController
{
    // page shell, the numbers are loaded by stats() below
    public function index()
    {
        return view("ProjectManager::dashboard");
    }

    public function stats()
    {
        $user_id = $this->member()->user_id;

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "stats" => [
                "projects" => Project::visibleTo($this->member())->count(),
                "open_tasks" => Task::openFor($user_id)->count(),
                "unread_messages" => Message::unreadFor($user_id)->count(),
                "members" => Member::count(),
            ],
        ]);
    }
}
