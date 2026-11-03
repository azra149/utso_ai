<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_bases', function (Blueprint $table) {
            $table->id();
            $table->string('title'); // Doküman / Bilgi Başlığı
            $table->string('category'); // Kategori (Örn: Rapor, Mevzuat, Şablon, Toplantı Notu)
            $table->string('author'); // Ekleyen / Sorumlu Kişi
            $table->string('file_path')->nullable(); // Dosya yolu (varsa)
            $table->text('description')->nullable(); // İçerik / Özet
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_bases');
    }
};