<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('procurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('method')->default('Doğrudan temin');
            $table->decimal('estimated_cost', 15, 2)->default(0);
            $table->unsignedTinyInteger('offer_count')->default(0);
            $table->string('vendor')->nullable();
            $table->decimal('contract_amount', 15, 2)->nullable();
            $table->date('planned_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('status')->default('Planlandı');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurements');
    }
};