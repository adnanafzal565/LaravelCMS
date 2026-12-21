<?php

namespace App\Modules\DoctorAppointment\Models;

use Illuminate\Database\Eloquent\Model;

// A group of settings kept as one JSON value, for example the "schedule" settings
class Setting extends Model
{
    protected $table = "doctor_appointment_settings";

    protected $fillable = ["key", "value"];

    protected function casts(): array
    {
        return [
            "value" => "array",
        ];
    }
}