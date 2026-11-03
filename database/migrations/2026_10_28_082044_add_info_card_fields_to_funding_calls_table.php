<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('funding_calls', function (Blueprint $table) {
            $table->string('program')->nullable()->after('institution');
            $table->string('support_per_project')->nullable()->after('budget');
            $table->string('support_rate')->nullable()->after('support_per_project');
            $table->string('cofinancing_rate')->nullable()->after('support_rate');
            $table->string('duration')->nullable()->after('cofinancing_rate');
            $table->text('eligible_applicants')->nullable();
            $table->text('partnership_requirements')->nullable();
            $table->text('priorities')->nullable();
            $table->text('eligible_activities')->nullable();
            $table->text('eligible_costs')->nullable();
            $table->unsignedTinyInteger('suitability_score')->nullable();
            $table->string('member_benefit')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('funding_calls', function (Blueprint $table) {
            $table->dropColumn([
                'program', 'support_per_project', 'support_rate', 'cofinancing_rate', 'duration',
                'eligible_applicants', 'partnership_requirements', 'priorities',
                'eligible_activities', 'eligible_costs', 'suitability_score', 'member_benefit',
            ]);
        });
    }
};