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
        Schema::create('needs', function (Blueprint $table) {
            $table->id();
            $table->string('problem'); // Problemin özeti
            $table->string('sector');  // Hangi sektör olduğu
            $table->string('source');  // İhtiyacın nereden geldiği (Örn: Üye, Komite)
            $table->string('priority'); // Öncelik durumu
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('needs');
    }
};
