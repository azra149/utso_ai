<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('metric', 50);
            $table->decimal('value', 15, 2)->nullable();
            $table->timestamps();

            $table->unique(['year', 'metric']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_entries');
    }
};