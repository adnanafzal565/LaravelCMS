<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_appointment_settings', function (Blueprint $table) {
            $table->id();
            // "schedule", later "reminders" and so on: one row per group of settings
            $table->string('key', 50)->unique();
            $table->json('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_appointment_settings');
    }
};