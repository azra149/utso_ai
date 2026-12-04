<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('project_memories') && ! Schema::hasColumn('project_memories', 'sample_documents')) {
            Schema::table('project_memories', function (Blueprint $table) {
                $table->text('sample_documents')->nullable();
            });
        }
    }

    public function down(): void
    {
    }
};
