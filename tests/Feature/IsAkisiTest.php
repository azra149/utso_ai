<?php

namespace Tests\Feature;

use App\Models\AramaGecmisi;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IsAkisiTest extends TestCase
{
    use RefreshDatabase;

    private function kullanici(string $rol): User
    {
        Role::findOrCreate($rol);
        $u = User::factory()->create();
        $u->assignRole($rol);

        return $u;
    }

    public function test_sss_yalniz_giris_yapana_gorunur(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Nasıl hesap açarım?');
        $this->get('/sss')->assertRedirect('/login');
        Faq::create(['category' => 'A', 'question' => 'Gizli soru', 'answer' => 'x', 'is_active' => false]);
        $this->actingAs($this->kullanici('uye'))->get('/sss')->assertOk()->assertSee('Nasıl hesap açarım?')->assertDontSee('Gizli soru');
    }

    public function test_tum_modul_sayfalari_acilir(): void
    {
        $this->actingAs($this->kullanici('super-admin'));
        foreach (config('moduller') as $modul) {
            foreach ($modul['sayfalar'] as $s) {
                $this->get(route($s[1]))->assertOk()->assertSee('modul-sekmeler');
            }
        }
    }

    public function test_sss_yonetimi_yetkiye_bagli(): void
    {
        $this->actingAs($this->kullanici('uye'))->get('/admin/faqs')->assertForbidden();
        $this->actingAs($this->kullanici('uzman'))->get('/admin/faqs')->assertOk();
        $this->post('/admin/faqs', ['category' => 'B', 'question' => 'Yeni?', 'answer' => 'Evet', 'is_active' => 1])->assertRedirect();
        $this->assertDatabaseHas('faqs', ['question' => 'Yeni?', 'is_active' => true]);
    }

    public function test_arama_gecmisi_kisiye_ozel(): void
    {
        $a = $this->kullanici('uzman');
        $b = $this->kullanici('uzman');
        $this->actingAs($a)->get('/admin/radar?q=Hibe')->assertOk();
        $this->actingAs($a)->get('/admin/radar?q=hibe')->assertOk();
        $this->assertSame(2, AramaGecmisi::where('user_id', $a->id)->value('usage_count'));
        $this->actingAs($b)->get('/admin/radar')->assertDontSee('hibe (2)');
        $this->actingAs($b)->delete('/arama-gecmisi');
        $this->assertSame(1, AramaGecmisi::count());
        $this->actingAs($a)->get('/arastirma')->assertOk()->assertSee('hibe (2)');
    }
}
