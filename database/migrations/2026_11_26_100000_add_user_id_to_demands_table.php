<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Üyelerin kendi bildirdiği ihtiyaçları ayırt edebilmek için sahibini tutar
    public function up(): void
    {
        if (Schema::hasColumn('demands', 'user_id')) {
            return;
        }

        Schema::table('demands', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('demands', 'user_id')) {
            return;
        }

        Schema::table('demands', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
