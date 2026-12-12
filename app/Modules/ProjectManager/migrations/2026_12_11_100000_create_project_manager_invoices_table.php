<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_manager_invoices', function (Blueprint $table) {
            $table->id();
            // INV-2026-0001
            $table->string('number', 30)->unique();
            // invoices are financial records: deleting a user must not silently delete them
            $table->foreignId('client_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('project_manager_projects')->nullOnDelete();
            // draft, sent, paid, void ("overdue" is worked out from the due date)
            $table->string('status', 20)->default('draft')->index();
            $table->date('issue_date');
            $table->date('due_date');
            $table->string('currency', 3)->default('USD');
            $table->decimal('tax_percent', 5, 2)->default(0);
            // money is stored in cents (whole numbers)
            $table->unsignedBigInteger('subtotal_cents')->default(0);
            $table->unsignedBigInteger('tax_cents')->default(0);
            $table->unsignedBigInteger('total_cents')->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_note')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_manager_invoices');
    }
};