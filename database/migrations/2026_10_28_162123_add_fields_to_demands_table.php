<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demands', function (Blueprint $table) {
            $table->text('expected_impact')->nullable();
            $table->unsignedTinyInteger('project_potential')->nullable();
            $table->string('potential_funding_source')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('demands', function (Blueprint $table) {
            $table->dropColumn(['expected_impact', 'project_potential', 'potential_funding_source']);
        });
    }
};