<?php

namespace Tests\Feature;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\YonetimTestCase;

class HesapTurleriTest extends YonetimTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('uye', 'web');
        Role::findOrCreate('misafir', 'web');
    }

    private function kayit(string $tur, string $eposta)
    {
        return $this->postla('/register', [
            'hesap_turu'            => $tur,
            'name'                  => 'Deneme Kişi',
            'email'                 => $eposta,
            'password'              => 'Sifre12345',
            'password_confirmation' => 'Sifre12345',
        ]);
    }

    public function test_misafir_onaysiz_girer_ve_misafir_rolu_alir(): void
    {
        $this->kayit('misafir', 'misafir@ornek.com')->assertRedirect(route('uye.panel'));

        $this->assertTrue(User::where('email', 'misafir@ornek.com')->first()->hasRole('misafir'));
        $this->assertAuthenticated();
    }

    public function test_utso_uyesi_onaysiz_girer_ve_uye_rolu_alir(): void
    {
        $this->kayit('uye', 'uye@ornek.com')->assertRedirect(route('uye.panel'));

        $this->assertTrue(User::where('email', 'uye@ornek.com')->first()->hasRole('uye'));
    }

    public function test_calisan_onay_bekler_rolsuz_kalir_ve_giris_yapamaz(): void
    {
        $this->kayit('calisan', 'calisan@ornek.com')->assertRedirect(route('login'));

        $kullanici = User::where('email', 'calisan@ornek.com')->first();
        $this->assertTrue($kullanici->roles->isEmpty());
        $this->assertGuest();

        $this->postla('/login', ['email' => 'calisan@ornek.com', 'password' => 'Sifre12345'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_misafir_ihtiyac_bildirim_sayfalarina_giremez_ama_aramayi_kullanir(): void
    {
        $misafir = $this->kullanici('misafir');

        foreach (['/uye', '/uye/eslestirici', '/uye/arastirma'] as $adres) {
            $this->actingAs($misafir)->get($adres)->assertOk();
        }

        foreach (['/uye/ihtiyac', '/uye/ihtiyac/create'] as $adres) {
            $this->actingAs($misafir)->get($adres)->assertForbidden();
        }
    }

    public function test_misafir_yonetim_alanina_giremez(): void
    {
        $this->actingAs($this->kullanici('misafir'))->get('/admin/dashboard')->assertForbidden();
    }

    public function test_gecersiz_hesap_turu_reddedilir(): void
    {
        $this->kayit('yonetici', 'hileci@ornek.com')->assertSessionHasErrors('hesap_turu');

        $this->assertNull(User::where('email', 'hileci@ornek.com')->first());
    }
}
