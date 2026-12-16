<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_manager_tasks', function (Blueprint $table) {
            // when the task moved to "done" (the dashboard chart counts these per day)
            $table->timestamp('completed_at')->nullable()->after('due_date')->index();
        });

        // tasks that are already done: their last change is the best guess we have
        DB::table('project_manager_tasks')->where('status', 'done')->update(['completed_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('project_manager_tasks', function (Blueprint $table) {
            $table->dropColumn('completed_at');
        });
    }
};