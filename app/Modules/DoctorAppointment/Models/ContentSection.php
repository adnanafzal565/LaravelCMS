<?php

namespace App\Modules\DoctorAppointment\Models;

use Illuminate\Database\Eloquent\Model;

// One section of the landing page (see LandingContent)
class ContentSection extends Model
{
    protected $table = "doctor_appointment_content";

    protected $fillable = ["section", "data"];

    protected function casts(): array
    {
        return [
            "data" => "array",
        ];
    }
}