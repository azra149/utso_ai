<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * GÜVENLİK KEMERİ: Testler asla gerçek veritabanında çalışmamalı;
     * veritabanı testleri tüm tabloları siler. Ayar yanlışsa daha en başta durdurur.
     */
    public function createApplication()
    {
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
