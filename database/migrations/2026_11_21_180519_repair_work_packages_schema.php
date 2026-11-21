<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Boş taslak olarak oluşmuş eski tabloyu sil (sadece id ve tarih sütunları varsa)
        if (Schema::hasTable('work_packages')
            && ! Schema::hasColumn('work_packages', 'project_id')
            && ! Schema::hasColumn('tasks', 'work_package_id')) {
            Schema::drop('work_packages');
        }

        if (! Schema::hasTable('work_packages')) {
            Schema::create('work_packages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained()->cascadeOnDelete();
                $table->string('code', 20);
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('lead')->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->timestamps();

                $table->unique(['project_id', 'code']);
            });
        }

        if (! Schema::hasColumn('tasks', 'work_package_id')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->foreignId('work_package_id')->nullable()->constrained('work_packages')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Geri alma gerekmiyor
    }
};