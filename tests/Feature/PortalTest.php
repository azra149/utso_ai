<?php

namespace Tests\Feature;

use App\Models\ExternalCall;
use App\Models\PortalContent;
use App\Models\User;
use App\Services\CagriFiltre;
use App\Services\LlmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    private function cagri(string $baslik, ?int $limit): ExternalCall
    {
        $c = ExternalCall::create(['uid' => $baslik, 'source' => 'KOSGEB', 'title' => $baslik, 'url' => 'https://example.com/' . md5($baslik)]);
        $c->forceFill(['support_max' => $limit])->save();

        return $c;
    }

    public function test_butce_ayristirma(): void
    {
        $f = new CagriFiltre;
        $this->assertSame([500000, 2000000], array_values(array_slice($f->cozumle('500 bin ile 2 milyon arası'), 0, 2)));
        $this->assertSame(1000000, $f->cozumle('1 milyon altı çağrılar')['max']);
        $this->assertSame(250000, $f->cozumle('en az 250 bin TL destek')['min']);
        $this->assertSame('azalan', $f->cozumle('en yüksek bütçeli çağrı')['sirala']);
        $this->assertNull($f->cozumle('2026 yılı çağrıları')['max']);
        $this->assertSame(750000, $f->deger(new ExternalCall(['support_amount' => '750.000 TL’ye kadar']), 'support_max'));
    }

    public function test_misafir_portali_yalniz_yayindakileri_gosterir_ve_asistan_calisir(): void
    {
        PortalContent::create(['type' => 'duyuru', 'title' => 'Yayindaki duyuru', 'status' => 'yayinda']);
        $taslak = PortalContent::create(['type' => 'duyuru', 'title' => 'Gizli taslak', 'status' => 'taslak']);
        $this->cagri('Küçük Hibe', 100000);
        $this->cagri('Büyük Hibe', 900000);
        $this->cagri('Belirsiz Hibe', null);
        $this->mock(LlmService::class)->shouldReceive('json')->andReturn(null);

        $this->get('/')->assertOk()->assertSee('Yayindaki duyuru')->assertDontSee('Gizli taslak')->assertSee('UTSO Asistan');
        $this->get("/portal/{$taslak->id}")->assertNotFound();
        $this->get('/cagrilar?sirala=azalan')->assertOk()->assertSeeInOrder(['Büyük Hibe', 'Küçük Hibe', 'Belirsiz Hibe']);
        $this->get('/cagrilar?max=200000')->assertSee('Küçük Hibe')->assertDontSee('Büyük Hibe')->assertDontSee('Belirsiz Hibe');
        $this->postJson('/asistan', ['soru' => 'en yüksek bütçeli hibe'])->assertOk()->assertJsonPath('cagrilar.0.baslik', 'Büyük Hibe')->assertJsonCount(0, 'projeler');
    }

    public function test_icerik_yonetimi_ve_arti_eksi(): void
    {
        Role::findOrCreate('uzman');
        $u = User::factory()->create();
        $u->assignRole('uzman');
        $c = $this->cagri('Test Çağrı', null);

        $this->post('/admin/portal', [])->assertRedirect('/login');
        $this->actingAs($u)->get('/admin/portal')->assertOk();
        $this->post('/admin/portal', ['type' => 'partner', 'title' => 'P', 'partner_type' => 'Proje ortağı', 'status' => 'yayinda'])->assertSessionHasErrors('source_url');
        $this->post('/admin/portal', ['type' => 'proje', 'title' => 'Proje A', 'status' => 'yayinda'])->assertSessionHasNoErrors();

        $this->mock(LlmService::class)->shouldReceive('json')->andReturn(['artilar' => [['metin' => 'Hibe var']], 'eksiler' => [['metin' => 'Süre kısa', 'dayanak' => 'x']]]);
        $this->post("/cagrilar/{$c->id}/arti-eksi")->assertSessionHas('success');
        $this->get("/cagrilar/{$c->id}")->assertOk()->assertSee('Hibe var')->assertSee('Süre kısa');
        $this->put("/cagrilar/{$c->id}/bilgi", ['support_max' => 5000])->assertSessionHasNoErrors();
    }
}
