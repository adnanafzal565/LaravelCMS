<?php

namespace App\Modules\DoctorAppointment\Controllers;

// The page of a premium feature in the free edition: what it is, and that it is premium.
class LockedController extends ModuleController
{
    public function show(string $feature)
    {
        $info = config("doctor_appointment.premium_features.{$feature}");

        abort_if(!$info, 404);

        return view("DoctorAppointment::locked", [
            "feature" => $feature,
            "info" => $info,
        ]);
    }
}