<?php

namespace Tests\Feature;

use App\Models\Demand;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\YonetimTestCase;

class UyeSistemiTest extends YonetimTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('uye', 'web');
    }

    private function uye(): User
    {
        return $this->kullanici('uye');
    }

    // PUT / DELETE gibi istekler için CSRF anahtarını testte kendimiz veriyoruz
    private function istek(User $kullanici, string $yontem, string $adres, array $veri = [])
    {
        return $this->actingAs($kullanici)
            ->withSession(['_token' => 'test'])
            ->call($yontem, $adres, $veri + ['_token' => 'test']);
    }

    private function bildirim(array $ek = []): array
    {
        return $ek + [
            'title'       => 'Nitelikli eleman bulamıyoruz',
            'firma'       => 'Örnek Mermer A.Ş.',
            'sector'      => 'Mermer',
            'priority'    => 'Yüksek',
            'description' => 'Üretim hattımız için kalifiye operatör bulamıyoruz ve bu üretimi yavaşlatıyor.',
        ];
    }

    public function test_uye_paneli_ve_sayfalari_acilir(): void
    {
        $uye = $this->uye();

        foreach (['/uye', '/uye/ihtiyac', '/uye/ihtiyac/create', '/uye/eslestirici'] as $adres) {
            $this->actingAs($uye)->get($adres)->assertOk();
        }
    }

    public function test_uye_yonetim_alanina_giremez(): void
    {
        $uye = $this->uye();

        foreach (['/admin/dashboard', '/admin/radar', '/admin/demands', '/admin/projects', '/admin/users'] as $adres) {
            $this->actingAs($uye)->get($adres)->assertForbidden();
        }
    }

    public function test_personel_uye_paneline_giremez(): void
    {
        $this->actingAs($this->kullanici('uzman'))->get('/uye')->assertForbidden();
    }

    public function test_misafir_uye_paneline_giremez(): void
    {
        $this->get('/uye')->assertRedirect('/login');
    }

    public function test_uye_ihtiyac_bildirir(): void
    {
        $uye = $this->uye();

        $this->istek($uye, 'POST', '/uye/ihtiyac', $this->bildirim())
            ->assertRedirect(route('uye.ihtiyac.index'));

        $kayit = Demand::where('user_id', $uye->id)->first();
        $this->assertNotNull($kayit);
        $this->assertSame('Beklemede', $kayit->status);
        $this->assertSame('Üye başvurusu: Örnek Mermer A.Ş.', $kayit->source);
        $this->assertSame('Belirtilmedi', $kayit->target_group);
    }

    public function test_uye_durumu_ve_puani_kendisi_belirleyemez(): void
    {
        $uye = $this->uye();

        $this->istek($uye, 'POST', '/uye/ihtiyac', $this->bildirim([
            'status'         => 'Kabul',
            'priority_score' => 100,
            'decided_by'     => 'ben',
            'user_id'        => 999,
        ]));

        $kayit = Demand::where('title', 'Nitelikli eleman bulamıyoruz')->first();
        $this->assertSame('Beklemede', $kayit->status);
        $this->assertNull($kayit->priority_score);
        $this->assertNull($kayit->decided_by);
        $this->assertSame($uye->id, $kayit->user_id);
    }

    public function test_uye_baskasinin_kaydini_goremez_ve_degistiremez(): void
    {
        $ben = $this->uye();
        $baskasi = $this->uye();

        $kayit = Demand::create([
            'user_id'      => $baskasi->id,
            'title'        => 'Gizli başkasının başlığı',
            'source'       => 'Üye başvurusu: X',
            'sector'       => 'Tekstil',
            'target_group' => 'Belirtilmedi',
            'priority'     => 'Orta',
            'description'  => 'Başkasına ait açıklama metni burada yer alıyor.',
            'status'       => 'Beklemede',
        ]);

        $this->actingAs($ben)->get('/uye/ihtiyac')->assertOk()->assertDontSee('Gizli başkasının başlığı');
        $this->actingAs($ben)->get(route('uye.ihtiyac.edit', $kayit))->assertNotFound();
        $this->istek($ben, 'PUT', route('uye.ihtiyac.update', $kayit), $this->bildirim())->assertNotFound();
        $this->istek($ben, 'DELETE', route('uye.ihtiyac.destroy', $kayit))->assertNotFound();

        $this->assertNotNull(Demand::find($kayit->id));
    }

    public function test_degerlendirilmis_bildirim_degistirilemez_ve_silinemez(): void
    {
        $uye = $this->uye();

        $kayit = Demand::create([
            'user_id'      => $uye->id,
            'title'        => 'Karara bağlanmış bildirim',
            'source'       => 'Üye başvurusu: X',
            'sector'       => 'Tekstil',
            'target_group' => 'Belirtilmedi',
            'priority'     => 'Orta',
            'description'  => 'Bu kayıt yönetici tarafından kabul edilmiş durumda.',
            'status'       => 'Kabul',
        ]);

        $this->actingAs($uye)->get(route('uye.ihtiyac.edit', $kayit))->assertRedirect(route('uye.ihtiyac.index'));
        $this->istek($uye, 'PUT', route('uye.ihtiyac.update', $kayit), $this->bildirim(['title' => 'Değiştirildi']))
            ->assertRedirect(route('uye.ihtiyac.index'));
        $this->istek($uye, 'DELETE', route('uye.ihtiyac.destroy', $kayit))->assertRedirect(route('uye.ihtiyac.index'));

        $this->assertSame('Karara bağlanmış bildirim', $kayit->fresh()->title);
        $this->assertNotNull(Demand::find($kayit->id));
    }

    public function test_en_fazla_on_bekleyen_bildirim_olur(): void
    {
        $uye = $this->uye();

        for ($i = 1; $i <= 10; $i++) {
            Demand::create([
                'user_id'      => $uye->id,
                'title'        => "Bekleyen {$i}",
                'source'       => 'Üye başvurusu: X',
                'sector'       => 'Tekstil',
                'target_group' => 'Belirtilmedi',
                'priority'     => 'Orta',
                'description'  => 'Bekleyen bildirim açıklaması burada yer alıyor.',
                'status'       => 'Beklemede',
            ]);
        }

        $this->istek($uye, 'POST', '/uye/ihtiyac', $this->bildirim())->assertSessionHasErrors('title');
        $this->assertSame(10, Demand::where('user_id', $uye->id)->count());
    }
}
