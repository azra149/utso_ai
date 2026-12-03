<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'unit')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('unit')->nullable();
            });
        }

        if (! Schema::hasColumn('funding_calls', 'start_date')) {
            Schema::table('funding_calls', function (Blueprint $table) {
                $table->date('start_date')->nullable();
            });
        }
    }

    public function down(): void
    {
    }
};