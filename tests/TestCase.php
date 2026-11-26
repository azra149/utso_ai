<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Testlerin kullanacağı ayarlar. Gerçek .env dosyasını ve bilgisayardaki
     * diğer ayarları ezer; böylece testler asla gerçek veritabanına bağlanmaz.
     */
    private const TEST_AYARLARI = [
        'APP_ENV'          => 'testing',
        'DB_CONNECTION'    => 'sqlite',
        'DB_DATABASE'      => ':memory:',
        'CACHE_STORE'      => 'array',
        'SESSION_DRIVER'   => 'array',
        'MAIL_MAILER'      => 'array',
        'QUEUE_CONNECTION' => 'sync',
        'BCRYPT_ROUNDS'    => '4',
    ];

    /**
     * GÜVENLİK KEMERİ: Testler asla gerçek veritabanında çalışmamalı;
     * veritabanı testleri tüm tabloları siler. Ayar yanlışsa daha en başta durdurur.
     */
    public function createApplication()
    {
        foreach (self::TEST_AYARLARI as $anahtar => $deger) {
            putenv("{$anahtar}={$deger}");
            $_ENV[$anahtar] = $deger;
            $_SERVER[$anahtar] = $deger;
        }

        $app = parent::createApplication();

        $baglanti = $app['config']->get('database.default');
        $veritabani = $app['config']->get("database.connections.{$baglanti}.database");

        if ($baglanti !== 'sqlite' || $veritabani !== ':memory:') {
            throw new \RuntimeException(
                "GÜVENLİK: Testler gerçek veritabanında çalıştırılamaz (bağlantı: {$baglanti}, veritabanı: {$veritabani}). "
                . 'phpunit.xml içindeki DB_CONNECTION=sqlite ve DB_DATABASE=:memory: satırlarını kontrol edin '
                . 've "php artisan config:clear" çalıştırın. Hiçbir veri silinmedi.'
            );
        }

        return $app;
    }
}