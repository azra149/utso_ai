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
        Schema::create('funding_calls', function (Blueprint $table) {
            $table->id();
            $table->string('title'); // Çağrı Başlığı (Örn: KOSGEB AR-GE Desteği)
            $table->string('institution'); // Destek Veren Kurum (Örn: TÜBİTAK, KOSGEB, Zafer Kalkınma Ajansı)
            $table->string('budget')->nullable(); // Bütçe / Destek Miktarı
            $table->date('deadline'); // Son Başvuru Tarihi
            $table->string('status')->default('Açık'); // Durum (Açık, Kapalı, Değerlendirmede)
            $table->text('description')->nullable(); // Çağrı Detayları
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('funding_calls');
    }
};