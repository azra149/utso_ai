<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('evaluation_id')->nullable()->unique()->after('strategic_goal_id')
                ->constrained('evaluations')->nullOnDelete();
            $table->foreignId('funding_call_id')->nullable()->after('evaluation_id')
                ->constrained('funding_calls')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('funding_call_id');
            $table->dropConstrainedForeignId('evaluation_id');
        });
    }
};