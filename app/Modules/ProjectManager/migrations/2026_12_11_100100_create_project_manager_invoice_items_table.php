<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_manager_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('project_manager_invoices')->cascadeOnDelete();
            $table->string('description');
            $table->decimal('quantity', 12, 2);
            $table->unsignedBigInteger('unit_price_cents');
            $table->unsignedBigInteger('amount_cents');
            // when the line was made from tracked hours: the time entries it bills
            $table->json('time_entry_ids')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_manager_invoice_items');
    }
};