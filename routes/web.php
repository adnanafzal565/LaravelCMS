<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\UserController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ApiKeyController;
use App\Http\Controllers\AppController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\SubDomainController;
use App\Http\Controllers\GamesController;
use App\Http\Controllers\ToolController;
use App\Http\Controllers\ProjectManagementController;
use App\Http\Controllers\ProductController;

use App\Http\Middleware\UserAuth;

Route::domain("{sub_domain}.adnan-tech.com")->group(function () {
    Route::get("/", [SubDomainController::class, "home"]);
});

Route::middleware("web")
    ->prefix("admin")
    ->group(base_path("routes/admin.php"));

// Route::get('/', function () {
//     return view('welcome');
// });

/*Route::get('/preview', function () {
    set_timezone();

    // dd(admin_email());

    $meta_data = \App\Modules\JobRunner\Models\JobMetaData::where("id", 7)->first();
    $mailable = new \App\Modules\JobRunner\Mails\JobRequestMail($meta_data);

    // $mailable = new \App\Mail\VerifyEmailMail("Adnan", 12345);
    // $mailable = new \App\Mail\WelcomeEmail("Adnan");
    return $mailable->render();

    // dispatch(new \App\Jobs\SendVerifyEmailJob("Adnan", "adnanafzal565@gmail.com", 12345));
    // dispatch(new \App\Jobs\SendWelcomeEmailJob("Adnan", "adnanafzal565@gmail.com"));
});*/

Route::get('/products/{slug}', [ProductController::class, 'show']);
Route::get('/products', [ProductController::class, 'index']);

Route::prefix('tools/project-management')->group(function () {

    // Public, read-only client view (secret token in the URL)
    Route::get('/shared/{token}', [ProjectManagementController::class, 'shared'])->name('pm.shared');
    Route::get('/shared/{token}/data', [ProjectManagementController::class, 'shared_data'])->name('pm.shared.data');

    // JSON API used by the React app (super admin only, checked in the controller)
    Route::prefix('api')->group(function () {
        Route::get('/data', [ProjectManagementController::class, 'data']);

        Route::post('/tasks', [ProjectManagementController::class, 'store']);
        Route::put('/tasks/{id}', [ProjectManagementController::class, 'update']);
        Route::delete('/tasks/{id}', [ProjectManagementController::class, 'destroy']);

        Route::get('/tasks/{id}/comments', [ProjectManagementController::class, 'comments']);
        Route::post('/tasks/{id}/comments', [ProjectManagementController::class, 'add_comment']);

        Route::post('/projects/{id}/share', [ProjectManagementController::class, 'share']);
        Route::delete('/projects/{id}/share', [ProjectManagementController::class, 'unshare']);
    });
});

Route::get('/tools', [ToolController::class, 'index'])->name('tools.index');
Route::get('/tools/{slug}', [ToolController::class, 'show'])->name('tools.show');

Route::group([
    "prefix" => "/games"
], function () {
    Route::get("/play/{slug}", [GamesController::class, "play"])->name("games.play");
    // Route::get("/pp3d", [GamesController::class, "pp3d"]);
    Route::get("/", [GamesController::class, "index"]);
});

Route::get("/embed/shutdown-the-human-patch", function () {
    return view("embeds/shutdown-the-human-patch");
});

Route::get("/embed/linkedout", function () {
    return view("embeds/linkedout");
});

Route::get("/business-os", function () {
    return redirect("/business-management-system");
});

Route::get("/bms", function () {
    return redirect("/business-management-system");
});

Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])
    ->name('newsletter.subscribe');

Route::get("/blogs", [PostController::class, "index"])
    ->name("blog.index");

Route::get("/apps", [AppController::class, "index"])
    ->name("apps.index");

Route::any("/apps/{identifier?}", [AppController::class, "detail"])
    ->name("apps.detail");

Route::any("/apps/detail/{identifier?}", [AppController::class, "detail"]);

Route::get("/api_keys/{id}/history", [ApiKeyController::class, "history"]);

Route::get("/api_keys", [ApiKeyController::class, "index"])
    ->name("api_keys.index");

Route::get("/messages/buffer_attachment/{id}/{token?}", [MessageController::class, "buffer_attachment"])
    ->name("messages.buffer_attachment");

Route::get("/author/{username}", [UserController::class, "view_profile"])
    ->name("author");

Route::post("/set_timezone", [UserController::class, "set_user_timezone"])
    ->name("timezone.update");

Route::get("/profile", [UserController::class, "profile"])
    ->name("profile");

Route::get("/change_password", [UserController::class, "change_password"])
    ->name("change_password");

Route::group([
    "middleware" => [UserAuth::class]
], function () {
    Route::post("/me", [UserController::class, "me"]);

    // for admin logout
    Route::get("/logout", [UserController::class, "logout"])
        ->name("logout");
});

Route::get("/email_verification/{email}", [UserController::class, "email_verification"])
    ->name("verification.email");

Route::get("/reset_password/{email}/{token}", [UserController::class, "reset_password_view"])
    ->name("password.reset");

Route::get("/forgot_password", [UserController::class, "forgot_password"])
    ->name("password.request");

Route::get("/register", [UserController::class, "register"])
    ->name("register");

Route::get("/login", [UserController::class, "login"])
    ->name("login");

Route::get("/", [UserController::class, "home"])
    ->name("home");

Route::get("/{slug}", [PageController::class, "detail"])
    ->where('slug', '^[a-zA-Z0-9-_]+$')
    ->name("pages.show");