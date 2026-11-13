<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('knowledge_bases', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->string('folder', 2)->nullable();   // 01 - 15 (Standart Proje Dosyası klasör kodu)
            $table->date('doc_date')->nullable();      // belgenin tarihi
            $table->index(['project_id', 'folder']);
        });
    }

    public function down(): void
    {
        Schema::table('knowledge_bases', function (Blueprint $table) {
            $table->dropIndex(['project_id', 'folder']);
            $table->dropConstrainedForeignId('project_id');
            $table->dropConstrainedForeignId('task_id');
            $table->dropColumn(['folder', 'doc_date']);
        });
    }
};