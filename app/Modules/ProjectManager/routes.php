<?php

use Illuminate\Support\Facades\Route;

use App\Http\Middleware\UserAuth;
use App\Modules\ProjectManager\Middleware\ActiveTheme;
use App\Modules\ProjectManager\Middleware\EnsureMember;
use App\Modules\ProjectManager\Controllers\LockedController;
use App\Modules\ProjectManager\Controllers\DashboardController;
use App\Modules\ProjectManager\Controllers\MemberController;
use App\Modules\ProjectManager\Controllers\ProjectController;
use App\Modules\ProjectManager\Controllers\TaskController;
use App\Modules\ProjectManager\Controllers\ChatController;
use App\Modules\ProjectManager\Controllers\TaskChatController;
use App\Modules\ProjectManager\Controllers\AttachmentController;
use App\Modules\ProjectManager\Controllers\InvoiceController;
use App\Modules\ProjectManager\Controllers\LedgerController;

// This site authenticates with Sanctum bearer tokens (not sessions), like /profile:
//   1. page routes are public GET "shells"; the browser loads the data afterwards
//   2. data routes are POST /api/project-manager/... protected by auth:sanctum

// ---- Pages (the theme layout redirects guests to /login in JavaScript) ----
Route::middleware(["web", ActiveTheme::class])
    ->prefix("project-manager")
    ->group(function () {

        Route::get("/", [DashboardController::class, "index"]);

        Route::get("/members", [MemberController::class, "index"]);

        Route::get("/projects", [ProjectController::class, "index"]);

        Route::get("/projects/{id}", [TaskController::class, "board"])->whereNumber("id");

        Route::get("/tasks", [TaskController::class, "index"]);

        Route::get("/invoices", [InvoiceController::class, "index"]);
        Route::get("/invoices/{id}", [InvoiceController::class, "page"])->whereNumber("id");

        Route::get("/ledger", [LedgerController::class, "index"]);

        Route::get("/chat", [ChatController::class, "index"]);

        // ---- Free pages go here (tasks, chat) ----
    });

// ---- Data (JSON) ----
Route::middleware([ActiveTheme::class, "auth:sanctum", UserAuth::class, EnsureMember::class])
    ->prefix("api/project-manager")
    ->group(function () {

        Route::post("/dashboard", [DashboardController::class, "stats"]);

        Route::post("/members/fetch", [MemberController::class, "fetch"]);
        Route::post("/members/invite", [MemberController::class, "invite"]);
        Route::post("/members/resend_invite", [MemberController::class, "resend_invite"]);
        Route::post("/members/update", [MemberController::class, "update"]);
        Route::post("/members/remove", [MemberController::class, "remove"]);

        Route::post("/projects/fetch", [ProjectController::class, "fetch"]);
        Route::post("/projects/store", [ProjectController::class, "store"]);
        Route::post("/projects/update", [ProjectController::class, "update"]);
        Route::post("/projects/delete", [ProjectController::class, "delete"]);

        Route::post("/chat/conversations", [ChatController::class, "conversations"]);
        Route::post("/chat/messages", [ChatController::class, "messages"]);
        Route::post("/chat/send", [ChatController::class, "send"]);
        Route::post("/chat/unread", [ChatController::class, "unread"]);

        Route::get("/attachments/{id}", [AttachmentController::class, "download"])->whereNumber("id");
        Route::post("/task-chat/messages", [TaskChatController::class, "messages"]);
        Route::post("/task-chat/send", [TaskChatController::class, "send"]);

        Route::post("/invoices/fetch", [InvoiceController::class, "fetch"]);
        Route::post("/invoices/show", [InvoiceController::class, "show"]);
        Route::post("/invoices/store", [InvoiceController::class, "store"]);
        Route::post("/invoices/update", [InvoiceController::class, "update"]);
        Route::post("/invoices/send", [InvoiceController::class, "send"]);
        Route::post("/invoices/pay", [InvoiceController::class, "pay"]);
        Route::post("/invoices/void", [InvoiceController::class, "void"]);
        Route::post("/invoices/delete", [InvoiceController::class, "delete"]);

        Route::post("/ledger/fetch", [LedgerController::class, "fetch"]);

        Route::post("/tasks/list", [TaskController::class, "list"]);
        Route::post("/tasks/fetch", [TaskController::class, "fetch"]);
        Route::post("/tasks/store", [TaskController::class, "store"]);
        Route::post("/tasks/update", [TaskController::class, "update"]);
        Route::post("/tasks/move", [TaskController::class, "move"]);
        Route::post("/tasks/delete", [TaskController::class, "delete"]);

        // ---- Free data routes go here ----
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
    ->prefix("project-manager")
    ->group(function () {
        foreach (array_keys(config("project_manager.premium_features")) as $feature)
        {
            if (!has_premium("project_manager", $feature))
            {
                Route::get("/{$feature}", [LockedController::class, "show"])
                    ->defaults("feature", $feature);
            }
        }
    });