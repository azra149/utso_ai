<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kacirilan_aramalar')) {
            return;
        }

        Schema::create('kacirilan_aramalar', function (Blueprint $table) {
            $table->id();
            $table->string('sorgu', 120)->unique();
            $table->unsignedInteger('sayac')->default(0);
            $table->timestamp('son_arama')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kacirilan_aramalar');
    }
};