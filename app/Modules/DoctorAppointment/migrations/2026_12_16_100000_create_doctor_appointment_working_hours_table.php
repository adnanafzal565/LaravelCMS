<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_appointment_working_hours', function (Blueprint $table) {
            $table->id();
            // 1 = Monday ... 7 = Sunday. A weekday can have several rows (a morning and an evening shift).
            $table->unsignedTinyInteger('weekday');
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();

            $table->index('weekday');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_appointment_working_hours');
    }
};