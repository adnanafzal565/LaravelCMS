<?php

use Illuminate\Support\Facades\Route;

use App\Http\Middleware\UserAuth;
use App\Modules\DoctorAppointment\Middleware\ActiveTheme;
use App\Modules\DoctorAppointment\Middleware\AdminOnly;
use App\Modules\DoctorAppointment\Controllers\AdminController;
use App\Modules\DoctorAppointment\Controllers\LandingAdminController;
use App\Modules\DoctorAppointment\Controllers\LockedController;
use App\Modules\DoctorAppointment\Controllers\ScheduleAdminController;

// This site authenticates with Sanctum bearer tokens (not sessions):
//   1. page routes are public GET "shells"; the browser loads the data afterwards, and the
//      theme's layouts send guests to the login page (and non-admins away from the admin panel)
//   2. data routes are POST /api/doctor-appointment/... protected by auth:sanctum

// ---- Pages ----
Route::middleware(["web", ActiveTheme::class])
    ->prefix("doctor-appointment")
    ->group(function () {

        // the module's own admin panel
        Route::get("/admin", [AdminController::class, "dashboard"]);
        Route::get("/admin/landing", [LandingAdminController::class, "index"]);
        Route::get("/admin/schedule", [ScheduleAdminController::class, "index"]);

        // ---- Free pages go here (schedule, appointments, patients, records, prescriptions) ----
    });

// ---- Data (JSON): administrator only ----
Route::middleware([ActiveTheme::class, "auth:sanctum", UserAuth::class, AdminOnly::class])
    ->prefix("api/doctor-appointment/admin")
    ->group(function () {

        Route::post("/landing/fetch", [LandingAdminController::class, "fetch"]);
        Route::post("/landing/save", [LandingAdminController::class, "save"]);
        Route::post("/landing/image", [LandingAdminController::class, "image"]);

        Route::post("/schedule/fetch", [ScheduleAdminController::class, "fetch"]);
        Route::post("/schedule/hours", [ScheduleAdminController::class, "save_hours"]);
        Route::post("/schedule/settings", [ScheduleAdminController::class, "save_settings"]);
        Route::post("/schedule/days-off/store", [ScheduleAdminController::class, "store_day_off"]);
        Route::post("/schedule/days-off/delete", [ScheduleAdminController::class, "delete_day_off"]);
        Route::post("/schedule/preview", [ScheduleAdminController::class, "preview"]);
    });

// ---- Premium ----
// With premium code: Premium/routes.php defines the real page + data routes
// of the features that are built.
$premium_routes = __DIR__ . "/Premium/routes.php";

if (is_premium() && file_exists($premium_routes))
{
    require $premium_routes;
}

// Every premium feature WITHOUT real code shows a locked page on the same url,
// so menu links never change between editions.
Route::middleware(["web", ActiveTheme::class])
    ->prefix("doctor-appointment/admin")
    ->group(function () {
        foreach (array_keys(config("doctor_appointment.premium_features")) as $feature)
        {
            if (!has_premium("doctor_appointment", $feature))
            {
                Route::get("/{$feature}", [LockedController::class, "show"])
                    ->defaults("feature", $feature);
            }
        }
    });