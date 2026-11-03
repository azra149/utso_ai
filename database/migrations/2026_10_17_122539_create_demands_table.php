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
        Schema::create('demands', function (Blueprint $table) {
            $table->id();
            $table->string('title'); // Problem veya İhtisas Başlığı
            $table->string('source'); // Kaynak (Üye, Komite, TSO vb.)
            $table->string('sector'); // Sektör
            $table->string('target_group'); // Hedef Grup
            $table->string('priority')->default('Orta'); // Öncelik (Düşük, Orta, Yüksek)
            $table->text('description')->nullable(); // Detaylı Açıklama
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('demands');
    }
};