<?php

use Illuminate\Support\Facades\Route;

use App\Http\Middleware\UserAuth;
use App\Modules\ProjectManager\Middleware\ActiveTheme;
use App\Modules\ProjectManager\Controllers\LockedController;

// "web" is required: routes loaded by a service provider
// do not get the web middleware group automatically
Route::middleware(["web", ActiveTheme::class, UserAuth::class])
    ->prefix("project-manager")
    ->group(function () {

        // ---- Free routes go here (clients, members, projects, tasks, chat) ----

        // ---- Premium ----
        // Real routes when premium code exists, otherwise a locked page on the
        // SAME urls, so menu links never change between editions.
        $premium_routes = __DIR__ . "/Premium/routes.php";

        if (is_premium() && file_exists($premium_routes))
        {
            require $premium_routes;
        }
        else
        {
            foreach (array_keys(config("project_manager.premium_features")) as $feature)
            {
                Route::get("/{$feature}", [LockedController::class, "show"])
                    ->defaults("feature", $feature);
            }
        }
    });