<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->date('start_date')->nullable()->after('assigned_to');
            $table->decimal('planned_budget', 15, 2)->default(0);
            $table->decimal('actual_spent', 15, 2)->default(0);
            $table->string('deliverable', 500)->nullable();
            $table->string('deliverable_status')->default('Bekliyor');
            $table->string('indicator')->nullable();
            $table->decimal('indicator_target', 15, 2)->nullable();
            $table->decimal('indicator_actual', 15, 2)->nullable();
            $table->text('evidence')->nullable();
            $table->boolean('evidence_collected')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn([
                'start_date', 'planned_budget', 'actual_spent', 'deliverable', 'deliverable_status',
                'indicator', 'indicator_target', 'indicator_actual', 'evidence', 'evidence_collected',
            ]);
        });
    }
};