<?php

use Illuminate\Support\Facades\Route;

use App\Http\Middleware\UserAuth;
use App\Modules\ProjectManager\Middleware\ActiveTheme;
use App\Modules\ProjectManager\Controllers\LockedController;
use App\Modules\ProjectManager\Controllers\DashboardController;

// This site authenticates with Sanctum bearer tokens (not sessions), like /profile:
//   1. page routes are public GET "shells"; the browser loads the data afterwards
//   2. data routes are POST /api/project-manager/... protected by auth:sanctum

// ---- Pages (the theme layout redirects guests to /login in JavaScript) ----
Route::middleware(["web", ActiveTheme::class])
    ->prefix("project-manager")
    ->group(function () {

        Route::get("/", [DashboardController::class, "index"]);

        // ---- Free pages go here (members, projects, tasks, chat) ----
    });

// ---- Data (JSON) ----
Route::middleware([ActiveTheme::class, "auth:sanctum", UserAuth::class])
    ->prefix("api/project-manager")
    ->group(function () {

        Route::post("/dashboard", [DashboardController::class, "stats"]);

        // ---- Free data routes go here ----
    });

// ---- Premium ----
// With premium code: Premium/routes.php defines its own page + data routes.
// Without it: the same urls show a locked page, so menu links never change.
$premium_routes = __DIR__ . "/Premium/routes.php";

if (is_premium() && file_exists($premium_routes))
{
    require $premium_routes;
}
else
{
    Route::middleware(["web", ActiveTheme::class])
        ->prefix("project-manager")
        ->group(function () {
            foreach (array_keys(config("project_manager.premium_features")) as $feature)
            {
                Route::get("/{$feature}", [LockedController::class, "show"])
                    ->defaults("feature", $feature);
            }
        });
}
