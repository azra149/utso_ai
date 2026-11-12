<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demands', function (Blueprint $table) {
            $table->string('status')->default('Beklemede'); // Beklemede, Kabul, Ret, Revizyon
            $table->unsignedTinyInteger('priority_score')->nullable();
            $table->text('decision_note')->nullable();
            $table->string('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
        });

        Schema::table('evaluations', function (Blueprint $table) {
            $table->foreignId('demand_id')->nullable()->after('funding_call_id')
                ->constrained('demands')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('demand_id');
        });

        Schema::table('demands', function (Blueprint $table) {
            $table->dropColumn(['status', 'priority_score', 'decision_note', 'decided_by', 'decided_at']);
        });
    }
};