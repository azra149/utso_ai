<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\YeniKayitTalebi;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\YonetimTestCase;

class GirisTest extends YonetimTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('uye', 'web');
    }

    public function test_rolu_olan_kullanici_giris_yapar(): void
    {
        $kullanici = $this->kullanici('uzman');

        $cevap = $this->postla('/login', ['email' => $kullanici->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($kullanici);
        $cevap->assertRedirect(route('admin.radar.index'));
    }

    public function test_uye_giris_yapinca_uye_paneline_gider(): void
    {
        $kullanici = $this->kullanici('uye');

        $cevap = $this->postla('/login', ['email' => $kullanici->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($kullanici);
        $cevap->assertRedirect(route('uye.panel'));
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
        $cevap->assertRedirect();
    }

    public function test_kayit_olan_onay_beklemeden_uye_olur_ve_panele_girer(): void
    {
        Notification::fake();
        $yonetici = $this->kullanici('yonetici');

        $cevap = $this->postla('/register', [
            'name'                  => 'Test Kişi',
            'email'                 => 'Test@Ornek.com',
            'password'              => 'Sifre12345',
            'password_confirmation' => 'Sifre12345',
        ]);

        $cevap->assertRedirect(route('uye.panel'));

        $kayit = User::where('email', 'test@ornek.com')->first();
        $this->assertNotNull($kayit);
        $this->assertTrue($kayit->hasRole('uye'));
        $this->assertAuthenticatedAs($kayit);

        Notification::assertSentTo($yonetici, YeniKayitTalebi::class);
    }

    public function test_bot_tuzagini_dolduran_kayit_olusmaz(): void
    {
        $this->postla('/register', [
            'name'                  => 'Bot',
            'email'                 => 'bot@ornek.com',
            'password'              => 'Sifre12345',
            'password_confirmation' => 'Sifre12345',
            'website'               => 'http://spam.example',
        ]);

        $this->assertNull(User::where('email', 'bot@ornek.com')->first());
        $this->assertGuest();
    }
}
