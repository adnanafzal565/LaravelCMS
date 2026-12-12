<?php

namespace App\Modules\DoctorAppointment\Controllers;

use App\Http\Controllers\Controller;

// Shared helpers for every controller of this module.
abstract class ModuleController extends Controller
{
    protected function error($message)
    {
        return response()->json([
            "status" => "error",
            "message" => $message,
        ]);
    }
}