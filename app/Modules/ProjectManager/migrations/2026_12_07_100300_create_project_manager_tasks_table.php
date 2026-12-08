<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_manager_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('project_manager_projects')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            // todo, in_progress, review, done
            $table->string('status', 30)->default('todo')->index();
            // low, medium, high
            $table->string('priority', 30)->default('medium');
            $table->date('due_date')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_manager_tasks');
    }
};
