<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Services\TakipServisi;
use Tests\YonetimTestCase;

class TakipTest extends YonetimTestCase
{
    public function test_geciken_faaliyet_projeyi_kirmizi_yapar(): void
    {
        $proje = $this->proje(['stage' => 'Uygulama']);
        Task::create([
            'project_id'  => $proje->id,
            'title'       => 'Geç kalan faaliyet',
            'assigned_to' => 'Test',
            'status'      => 'Devam Ediyor',
            'due_date'    => now()->subDays(3)->toDateString(),
        ]);

        $durum = app(TakipServisi::class)->projeDurumu($proje);

        $this->assertSame('GECİKTİ', $durum['etiket']);
        $this->assertSame(0, $durum['oncelik']);
    }

    public function test_yeni_sayfalar_acilir(): void
    {
        $proje = $this->proje(['stage' => 'Uygulama']);
        $yonetici = $this->kullanici('yonetici');

        $this->actingAs($yonetici)->get(route('admin.takip.ozet'))->assertOk()->assertSee($proje->title);
        $this->actingAs($yonetici)->get(route('admin.takip.birim', ['proje' => $proje->id]))->assertOk();
        $this->actingAs($yonetici)->get(route('admin.yonlendirici', ['q' => 'kosgeb']))->assertOk()->assertSee('KOSGEB');
    }
}