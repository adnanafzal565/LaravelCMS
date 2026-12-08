<?php

namespace App\Modules\ProjectManager\Controllers;

use App\Http\Controllers\Controller;

class LockedController extends Controller
{
    public function show(string $feature)
    {
        $info = config("project_manager.premium_features.{$feature}");

        abort_if(!$info, 404);

        return view("ProjectManager::locked", [
            "feature" => $feature,
            "info" => $info,
        ]);
    }
}
