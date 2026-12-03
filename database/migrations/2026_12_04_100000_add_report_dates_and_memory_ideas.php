<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['interim_report_date', 'final_report_date'] as $kolon) {
            if (! Schema::hasColumn('projects', $kolon)) {
                Schema::table('projects', function (Blueprint $table) use ($kolon) {
                    $table->date($kolon)->nullable();
                });
            }
        }

        if (! Schema::hasColumn('project_memories', 'new_ideas')) {
            Schema::table('project_memories', function (Blueprint $table) {
                $table->text('new_ideas')->nullable();
            });
        }
    }

    public function down(): void
    {
    }
};
