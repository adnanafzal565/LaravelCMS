<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_appointment_days_off', function (Blueprint $table) {
            $table->id();
            // the doctor is away from date_from to date_to, both days included
            $table->date('date_from');
            $table->date('date_to');
            $table->string('reason', 120)->nullable();
            $table->timestamps();

            $table->index(['date_from', 'date_to']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_appointment_days_off');
    }
};