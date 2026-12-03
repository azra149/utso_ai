<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('project_memories')) {
            return;
        }

        Schema::create('project_memories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id')->unique();
            $table->text('achievements')->nullable();
            $table->text('problems')->nullable();
            $table->text('lessons')->nullable();
            $table->text('experts')->nullable();
            $table->text('training_materials')->nullable();
            $table->string('service_status', 30)->default('Planlanmadı');
            $table->string('service_name')->nullable();
            $table->date('service_start')->nullable();
            $table->text('service_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_memories');
    }
};