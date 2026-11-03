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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('title'); // Proje Başlığı
            $table->string('code')->nullable(); // Proje Kodu (Örn: UTSO-2026-01)
            $table->string('manager'); // Proje Yöneticisi / Sorumlusu
            $table->string('program'); // Destek / Hibe Programı (Örn: Zafer Kalkınma Ajansı)
            $table->decimal('budget', 15, 2)->default(0); // Toplam Bütçe
            $table->string('stage'); // Aşama: Teklif Hazırlık, Başvuru Yapıldı, Yürütmede, Tamamlandı, İptal
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};