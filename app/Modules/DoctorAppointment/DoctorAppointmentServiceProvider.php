<?php

namespace App\Modules\DoctorAppointment;

use Illuminate\Support\ServiceProvider;

class DoctorAppointmentServiceProvider extends ServiceProvider
{
    public function register()
    {
        // config key = module name in snake_case
        $this->mergeConfigFrom(__DIR__ . "/config.php", "doctor_appointment");
    }

    public function boot()
    {
        $this->loadRoutesFrom(__DIR__ . "/routes.php");
        $this->loadViewsFrom(__DIR__ . "/Views", "DoctorAppointment");
        $this->loadMigrationsFrom(__DIR__ . "/migrations");

        // premium parts load only when the global toggle is on AND the folder exists
        if (is_premium() && is_dir(__DIR__ . "/Premium"))
        {
            $this->loadViewsFrom(__DIR__ . "/Premium/Views", "DoctorAppointmentPremium");
            $this->loadMigrationsFrom(__DIR__ . "/Premium/migrations");
        }
    }
}