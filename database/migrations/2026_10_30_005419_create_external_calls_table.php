<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_calls', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 40)->unique();      // sayfa adresinden üretilen benzersiz kimlik
            $table->string('source');                  // KOSGEB / TÜBİTAK
            $table->text('title');
            $table->string('call_code')->nullable();
            $table->text('url');
            $table->longText('raw_content')->nullable();
            $table->text('ai_summary')->nullable();    // LLM özeti
            $table->text('ai_keywords')->nullable();
            $table->text('support_amount')->nullable();
            $table->text('eligible')->nullable();
            $table->date('deadline')->nullable();
            $table->date('published_at')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->foreignId('funding_call_id')->nullable()->constrained('funding_calls')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_calls');
    }
};