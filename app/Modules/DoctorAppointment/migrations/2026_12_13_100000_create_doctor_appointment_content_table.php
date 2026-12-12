<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_appointment_content', function (Blueprint $table) {
            $table->id();
            // general, hero, about, services, testimonials, faq, contact, seo
            $table->string('section', 50)->unique();
            $table->json('data');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_appointment_content');
    }
};