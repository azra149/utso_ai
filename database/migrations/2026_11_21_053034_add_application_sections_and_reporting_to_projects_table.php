<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->text('methodology')->nullable();
            $table->text('management_plan')->nullable();
            $table->text('communication_plan')->nullable();
            $table->text('milestones')->nullable();
            $table->string('report_frequency')->nullable();
            $table->date('next_report_date')->nullable();
            $table->text('report_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['methodology', 'management_plan', 'communication_plan', 'milestones', 'report_frequency', 'next_report_date', 'report_note']);
        });
    }
};