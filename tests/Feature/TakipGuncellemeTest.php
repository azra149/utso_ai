<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Services\TakipServisi;
use Tests\YonetimTestCase;

class TakipGuncellemeTest extends YonetimTestCase
{
    public function test_birim_gorevi_gunceller_ve_ozet_yansir(): void
    {
        $proje = $this->proje(['stage' => 'Uygulama']);
        $gorev = Task::create([
            'project_id' => $proje->id, 'title' => 'Geç kalan', 'assigned_to' => 'Test',
            'status' => 'Devam Ediyor', 'due_date' => now()->subDays(2)->toDateString(),
        ]);
        $this->assertSame('GECİKTİ', app(TakipServisi::class)->projeDurumu($proje)['etiket']);

        $this->actingAs($this->kullanici('birim'))
            ->withSession(['_token' => 'test'])
            ->put(route('admin.takip.gorev', $gorev->id), [
                '_token' => 'test', 'status' => 'Tamamlandı',
                'due_date' => now()->subDays(2)->toDateString(), 'evidence_collected' => 1,
            ])->assertRedirect();

        $this->assertSame('YOLUNDA', app(TakipServisi::class)->projeDurumu($proje->fresh())['etiket']);
    }

    public function test_bes_asama_eslemesi(): void
    {
        $servis = app(TakipServisi::class);

        $this->assertSame('Planlama', $servis->asama($this->proje(['stage' => 'Hazırlanıyor'])));
        $this->assertSame('Başvuru', $servis->asama($this->proje(['stage' => 'Başvuruldu'])));
        $this->assertSame('Uygulama', $servis->asama($this->proje(['stage' => 'Uygulama'])));
        $this->assertSame('Raporlama', $servis->asama($this->proje(['stage' => 'Uygulama', 'next_report_date' => now()->addDays(10)->toDateString()])));
        $this->assertSame('Kapanış', $servis->asama($this->proje(['stage' => 'Tamamlandı'])));
    }

    public function test_uye_arastirma_sayfasini_acar_ama_takibi_acamaz(): void
    {
        \Spatie\Permission\Models\Role::findOrCreate('uye', 'web');
        $uye = $this->kullanici('uye');

        $this->actingAs($uye)->get(route('uye.arastirma', ['q' => 'kosgeb']))->assertOk()->assertSee('KOSGEB');
        $this->actingAs($uye)->get(route('admin.takip.ozet'))->assertForbidden();
    }
}
