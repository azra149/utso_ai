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
        Schema::create('fund_calls', function (Blueprint $table) {
            $table->id();
            $table->string('title');       // Çağrı / Fon Adı
            $table->string('agency');      // Finansman Kurumu (Örn: KOSGEB, AB, TÜBİTAK)
            $table->string('budget');      // Toplam Bütçe / Destek Miktarı
            $table->date('deadline');      // Son Başvuru Tarihi
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fund_calls');
    }
};
