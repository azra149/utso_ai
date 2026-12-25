<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('portal_contents', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->index();
            $t->string('title', 200);
            $t->string('summary', 500)->nullable();
            $t->text('content')->nullable();
            $t->string('partner_type', 60)->nullable();
            $t->string('partners', 500)->nullable();
            $t->string('location', 200)->nullable();
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->string('source_url', 500)->nullable();
            $t->string('image_path')->nullable();
            $t->string('status', 10)->default('taslak')->index();
            $t->unsignedInteger('sort_order')->default(0);
            $t->date('checked_at')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->string('updated_by', 120)->nullable();
            $t->timestamps();
        });

        Schema::table('external_calls', function (Blueprint $t) {
            $t->date('start_date')->nullable();
            $t->unsignedBigInteger('total_budget')->nullable();
            $t->unsignedBigInteger('support_max')->nullable();
            $t->unsignedTinyInteger('support_rate')->nullable();
            $t->string('cofinance', 500)->nullable();
            $t->text('documents')->nullable();
            $t->date('checked_at')->nullable();
            $t->text('pros_cons')->nullable();
        });

        Schema::table('faqs', function (Blueprint $t) {
            $t->boolean('is_public')->default(false);
            $t->string('updated_by', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_contents');
        Schema::table('external_calls', fn (Blueprint $t) => $t->dropColumn(['start_date', 'total_budget', 'support_max', 'support_rate', 'cofinance', 'documents', 'checked_at', 'pros_cons']));
        Schema::table('faqs', fn (Blueprint $t) => $t->dropColumn(['is_public', 'updated_by']));
    }
};
