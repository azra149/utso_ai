<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_item_id')->constrained('budget_items')->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_no', 80)->nullable();
            $table->date('invoice_date')->nullable();
            $table->string('vendor', 150);
            $table->decimal('amount', 15, 2);
            $table->date('payment_date')->nullable();
            $table->string('status')->default('Ödendi'); // Ödendi, Bekliyor
            $table->string('document_note')->nullable();
            $table->timestamps();

            $table->index('invoice_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_payments');
    }
};