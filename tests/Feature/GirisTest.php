<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\YonetimTestCase;

class GirisTest extends YonetimTestCase
{
    public function test_rolu_olan_kullanici_giris_yapar(): void
    {
        $kullanici = $this->kullanici('uzman');

        $cevap = $this->postla('/login', ['email' => $kullanici->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($kullanici);
        $cevap->assertRedirect(route('admin.radar.index'));
    }

    public function test_rolu_olmayan_kullanici_giremez(): void
    {
        $kullanici = $this->kullanici();

        $cevap = $this->postla('/login', ['email' => $kullanici->email, 'password' => 'password']);

        $this->assertGuest();
        $cevap->assertSessionHasErrors('email');
    }

    public function test_yanlis_sifreyle_giris_yapilamaz(): void
    {
        $kullanici = $this->kullanici('uzman');

        $cevap = $this->postla('/login', ['email' => $kullanici->email, 'password' => 'yanlis-sifre']);

        $this->assertGuest();
        $cevap->assertSessionHasErrors('email');
    }

    public function test_cikis_yapilabilir(): void
    {
        $kullanici = $this->kullanici('uzman');

        $cevap = $this->actingAs($kullanici)
            ->withSession(['_token' => 'test'])
            ->post('/logout', ['_token' => 'test']);

        $this->assertGuest();
        $cevap->assertRedirect('/login');
    }

    public function test_kayit_talebi_rolsuz_kullanici_olusturur(): void
    {
        Notification::fake();

        $cevap = $this->postla('/register', [
            'name'                  => 'Test Kişi',
            'email'                 => 'Test@Ornek.com',
            'password'              => 'Sifre12345',
            'password_confirmation' => 'Sifre12345',
        ]);

        $cevap->assertRedirect('/login');
        $this->assertGuest();

        $kayit = User::where('email', 'test@ornek.com')->first();
        $this->assertNotNull($kayit);
        $this->assertFalse($kayit->hasAnyRole(self::ROLLER));
    }
}