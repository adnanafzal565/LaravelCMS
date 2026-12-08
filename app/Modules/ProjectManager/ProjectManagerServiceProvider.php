<?php

namespace App\Modules\ProjectManager;

use Illuminate\Support\ServiceProvider;

class ProjectManagerServiceProvider extends ServiceProvider
{
    public function register()
    {
        // config key = module name in snake_case
        $this->mergeConfigFrom(__DIR__ . "/config.php", "project_manager");
    }

    public function boot()
    {
        $this->loadRoutesFrom(__DIR__ . "/routes.php");
        $this->loadViewsFrom(__DIR__ . "/Views", "ProjectManager");
        $this->loadMigrationsFrom(__DIR__ . "/migrations");

        // premium parts load only when the global toggle is on AND the folder exists
        if (is_premium() && is_dir(__DIR__ . "/Premium"))
        {
            $this->loadViewsFrom(__DIR__ . "/Premium/Views", "ProjectManagerPremium");
            $this->loadMigrationsFrom(__DIR__ . "/Premium/migrations");
        }
    }
}
