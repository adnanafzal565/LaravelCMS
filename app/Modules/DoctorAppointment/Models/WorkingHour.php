<?php

namespace App\Modules\DoctorAppointment\Models;

use Illuminate\Database\Eloquent\Model;

// One shift of the doctor's week, for example Monday 09:00 - 13:00
class WorkingHour extends Model
{
    protected $table = "doctor_appointment_working_hours";

    protected $fillable = ["weekday", "start_time", "end_time"];
}