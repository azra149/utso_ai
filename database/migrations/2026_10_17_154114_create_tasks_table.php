<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade'); // Hangi projeye ait olduğu
            $table->string('title'); // Görev / İş Paketi Adı
            $table->string('assigned_to'); // Görev Sorumlusu
            $table->date('due_date')->nullable(); // Bitiş Tarihi
            $table->integer('progress')->default(0); // İlerleme Yüzdesi (0 - 100)
            $table->string('status')->default('Yapılacak'); // Yapılacak, Devam Ediyor, Tamamlandı, Ertelendi
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};