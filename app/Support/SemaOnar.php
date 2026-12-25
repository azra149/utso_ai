<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Üye sistemi için gereken veritabanı alanının (demands.user_id) var olduğundan emin olur.
 * "php artisan migrate" çalıştırılmamış ya da yarıda kalmışsa, eksik alanı kendisi ekler;
 * böylece üye paneli hata verip çökmez.
 */
class SemaOnar
{
    private static ?bool $hazir = null;

    // Yeni tablolar eksikse (veritabanı güncellenmemişse) kendisi oluşturur
    public static function yeniTablolar(): void
    {
        foreach ([
            'faqs'           => '2026_12_25_100000_create_faqs_and_search_histories',
            'followed_calls' => '2026_12_25_120000_create_followed_calls_table',
            'portal_contents' => '2026_12_25_140000_create_portal_and_call_fields',
        ] as $tablo => $dosya) {
            try {
                if (! Schema::hasTable($tablo)) {
                    \Illuminate\Support\Facades\Artisan::call('migrate', ['--path' => "database/migrations/$dosya.php", '--force' => true]);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    public static function demandsUserId(): bool
    {
        if (self::$hazir !== null) {
            return self::$hazir;
        }

        try {
            if (Schema::hasColumn('demands', 'user_id')) {
                return self::$hazir = true;
            }

            // Önce yabancı anahtarlı eklemeyi dene
            try {
                Schema::table('demands', function (Blueprint $tablo) {
                    $tablo->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
                });
            } catch (\Throwable $e) {
                // Yabancı anahtar eklenemediyse (tablo türü uyumsuzsa) anahtarsız ekle
                if (! Schema::hasColumn('demands', 'user_id')) {
                    Schema::table('demands', function (Blueprint $tablo) {
                        $tablo->unsignedBigInteger('user_id')->nullable()->after('id')->index();
                    });
                }
            }

            return self::$hazir = Schema::hasColumn('demands', 'user_id');
        } catch (\Throwable $e) {
            report($e);

            return self::$hazir = false;
        }
    }
}
