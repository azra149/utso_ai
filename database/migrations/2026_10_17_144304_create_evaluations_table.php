<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->string('project_title'); // Değerlendirilen Proje / Fikir Adı
            $table->string('evaluator'); // Değerlendirmeyi Yapan Kişi / Komite
            $table->integer('strategic_fit'); // Stratejik Uygunluk Puanı (1-10)
            $table->integer('feasibility'); // Uygulanabilirlik Puanı (1-10)
            $table->integer('impact'); // Etki / Fayda Puanı (1-10)
            $table->string('decision'); // Karar: Go (Onay), No-Go (Red), Hold (Beklemede)
            $table->text('notes')->nullable(); // Değerlendirme Notları
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluations');
    }
};