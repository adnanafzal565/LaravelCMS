<?php

namespace App\Modules\DoctorAppointment\Models;

use Illuminate\Database\Eloquent\Model;

// A period when the doctor does not see patients (holiday, conference, ...)
class DayOff extends Model
{
    protected $table = "doctor_appointment_days_off";

    protected $fillable = ["date_from", "date_to", "reason"];

    protected function casts(): array
    {
        return [
            "date_from" => "date:Y-m-d",
            "date_to" => "date:Y-m-d",
        ];
    }
}