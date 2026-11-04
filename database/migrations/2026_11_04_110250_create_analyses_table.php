<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analyses', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);                      // 'belge' (Ajan 3) veya 'go_oneri' (Ajan 4)
            $table->string('subject_type', 60)->nullable();  // Evaluation, KnowledgeBase, Project...
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('title');
            $table->json('result')->nullable();              // ajanın ürettiği yapılandırılmış sonuç
            $table->string('model_used', 80)->nullable();    // hangi yapay zeka modeli üretti
            $table->string('status', 20)->default('Taslak'); // Taslak / Onaylandı / Reddedildi
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analyses');
    }
};