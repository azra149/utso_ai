<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('application_no')->nullable();
            $table->date('application_date')->nullable();
            $table->date('expected_result_date')->nullable();
            $table->text('info_request')->nullable();
            $table->text('next_action')->nullable();
            $table->string('responsible')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['application_no', 'application_date', 'expected_result_date', 'info_request', 'next_action', 'responsible']);
        });
    }
};