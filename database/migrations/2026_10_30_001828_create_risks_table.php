<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('kind')->default('Risk'); // Risk veya Sorun
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('probability')->nullable(); // 1-5
            $table->unsignedTinyInteger('impact')->nullable();      // 1-5
            $table->unsignedTinyInteger('score')->nullable();       // olasılık x etki
            $table->text('preventive_action')->nullable();
            $table->text('corrective_action')->nullable();
            $table->string('responsible')->nullable();
            $table->date('due_date')->nullable();
            $table->string('status')->default('Açık');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risks');
    }
};