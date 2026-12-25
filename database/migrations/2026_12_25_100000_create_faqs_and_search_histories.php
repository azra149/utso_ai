<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('category', 80);
            $t->string('question', 255);
            $t->text('answer');
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('search_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('term', 120);
            $t->string('normalized_term', 120);
            $t->unsignedInteger('usage_count')->default(1);
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'normalized_term']);
        });

        // Yalnızca sistemin kullanımıyla ilgili başlangıç soruları (kurumsal bilgiler panelden eklenir)
        foreach ([
            ['Platform', 'Nasıl hesap açarım?', 'Ana sayfadaki "Kayıt Ol" düğmesine tıklayıp formu doldurun.'],
            ['Platform', 'İşletmemin ihtiyacını nasıl bildiririm?', 'Giriş yaptıktan sonra Üye Paneli içindeki "İhtiyaç / Problem Bildir" sayfasını kullanın.'],
            ['Destekler', 'Bana uygun çağrıyı nasıl bulurum?', 'Giriş yaptıktan sonra Çağrı Eşleştirici sayfasına sorununuzu yazın. Sonuçlar bilgilendirme amaçlıdır; resmî çağrı metnini esas alın.'],
        ] as $i => [$c, $q, $a]) {
            DB::table('faqs')->insert(['category' => $c, 'question' => $q, 'answer' => $a, 'sort_order' => $i + 1, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('search_histories');
        Schema::dropIfExists('faqs');
    }
};
