<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_manager_message_attachments', function (Blueprint $table) {
            $table->id();
            // the files are removed together with their message (cascade)
            $table->foreignId('message_id')->constrained('project_manager_messages')->cascadeOnDelete();
            // the name the sender gave the file, shown when downloading
            $table->string('original_name');
            // where the file lives on the "private" disk, e.g. attachments/2026/12/09/<uuid>.pdf
            $table->string('path');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_manager_message_attachments');
    }
};