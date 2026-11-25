<?php

namespace Tests;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

/**
 * Veritabanı ve rol gerektiren testlerin ortak tabanı.
 */
abstract class YonetimTestCase extends TestCase
{
    use RefreshDatabase;

    protected const ROLLER = ['super-admin', 'yonetici', 'uzman', 'mali-idari', 'birim'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::ROLLER as $rol) {
            Role::findOrCreate($rol, 'web');
        }
    }

    protected function kullanici(?string $rol = null): User
    {
        $kullanici = User::factory()->create();

        if ($rol) {
            $kullanici->assignRole($rol);
        }

        return $kullanici;
    }

    // CSRF anahtarını testte kendimiz veriyoruz, böylece ortam ayarından etkilenmez
    protected function postla(string $adres, array $veri = [])
    {
        return $this->withSession(['_token' => 'test'])->post($adres, $veri + ['_token' => 'test']);
    }

    protected function proje(array $ek = []): Project
    {
        return Project::create($ek + [
            'title'    => 'Test Projesi',
            'manager'  => 'Test Yönetici',
            'program'  => 'Test Programı',
            'budget'   => 100000,
            'currency' => 'TRY',
            'stage'    => 'Hazırlanıyor',
            'role'     => 'Proje Sahibi',
        ]);
    }
}