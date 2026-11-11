<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_gates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('gate'); // kalite, kickoff, kapanis, kurumsal
            $table->json('items')->nullable();
            $table->string('status')->default('Taslak'); // Taslak, Onay Bekliyor, Onaylandı, Düzeltme Gerekli
            $table->text('note')->nullable();
            $table->string('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'gate']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_gates');
    }
};