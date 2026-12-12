<?php

namespace App\Modules\DoctorAppointment\Controllers;

// The pages of the module's own admin panel. They are shells (the data comes from the API,
// which only an administrator can use); the theme's admin layout sends everyone else away.
class AdminController extends ModuleController
{
    public function dashboard()
    {
        return view("DoctorAppointment::admin/dashboard");
    }
}