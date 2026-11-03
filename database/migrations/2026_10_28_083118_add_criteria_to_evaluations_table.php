<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            // Eski 3 puan alanı artık zorunlu değil
            $table->integer('strategic_fit')->nullable()->change();
            $table->integer('feasibility')->nullable()->change();
            $table->integer('impact')->nullable()->change();

            $table->foreignId('funding_call_id')->nullable()->after('id')
                  ->constrained('funding_calls')->nullOnDelete();
            $table->json('criteria')->nullable();
            $table->unsignedTinyInteger('score')->nullable();
            $table->text('decision_reason')->nullable();
            $table->string('approval_status')->default('Onay Bekliyor');
            $table->string('approved_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('funding_call_id');
            $table->dropColumn(['criteria', 'score', 'decision_reason', 'approval_status', 'approved_by']);
        });
    }
};