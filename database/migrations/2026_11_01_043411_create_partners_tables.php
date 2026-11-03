<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('country')->nullable();
            $table->string('org_type')->nullable();
            $table->string('sector')->nullable();
            $table->text('expertise')->nullable();
            $table->string('target_group')->nullable();
            $table->text('previous_projects')->nullable();
            $table->unsignedTinyInteger('technical_capacity')->nullable();
            $table->unsignedTinyInteger('financial_capacity')->nullable();
            $table->unsignedTinyInteger('experience_level')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('website')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('project_partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('Ortak');
            $table->text('work_packages')->nullable();
            $table->decimal('budget_share', 15, 2)->nullable();
            $table->string('status')->default('Aday');
            $table->string('documents_status')->default('Eksik');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'partner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_partners');
        Schema::dropIfExists('partners');
    }
};