<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('projects')->where('stage', 'Revizyon/Clarification')->update(['stage' => 'Revizyon / Açıklama Talebi']);
    }

    public function down(): void
    {
        DB::table('projects')->where('stage', 'Revizyon / Açıklama Talebi')->update(['stage' => 'Revizyon/Clarification']);
    }
};
