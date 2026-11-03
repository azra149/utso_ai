<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('currency', 3)->default('TRY')->after('budget');
            $table->string('role')->nullable()->after('stage');
            $table->text('partners')->nullable();
            $table->date('contract_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['currency', 'role', 'partners', 'contract_date']);
        });
    }
};