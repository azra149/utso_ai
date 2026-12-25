<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('followed_calls', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('external_call_id');
            $t->timestamps();
            $t->unique(['user_id', 'external_call_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('followed_calls');
    }
};
