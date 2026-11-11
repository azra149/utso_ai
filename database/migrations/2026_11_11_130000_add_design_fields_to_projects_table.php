<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $alanlar = [
        'problem', 'need', 'general_objective', 'specific_objectives', 'target_group',
        'expected_outputs', 'expected_results', 'indicators', 'expected_impact',
        'stakeholders', 'assumptions', 'sustainability_plan', 'dissemination_plan', 'visibility_plan',
        'design_status', 'design_note', 'design_approved_by', 'design_approved_at',
    ];

    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->text('problem')->nullable();
            $table->text('need')->nullable();
            $table->text('general_objective')->nullable();
            $table->text('specific_objectives')->nullable();
            $table->text('target_group')->nullable();
            $table->text('expected_outputs')->nullable();
            $table->text('expected_results')->nullable();
            $table->text('indicators')->nullable();
            $table->text('expected_impact')->nullable();
            $table->text('stakeholders')->nullable();
            $table->text('assumptions')->nullable();
            $table->text('sustainability_plan')->nullable();
            $table->text('dissemination_plan')->nullable();
            $table->text('visibility_plan')->nullable();
            $table->string('design_status')->default('Taslak');
            $table->text('design_note')->nullable();
            $table->string('design_approved_by')->nullable();
            $table->timestamp('design_approved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn($this->alanlar);
        });
    }
};