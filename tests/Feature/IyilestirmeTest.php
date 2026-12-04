<?php

namespace Tests\Feature;

use App\Models\KacirilanArama;
use App\Models\Project;
use Database\Seeders\SunumVerisiSeeder;
use Tests\YonetimTestCase;

class IyilestirmeTest extends YonetimTestCase
{
    public function test_bulunamayan_arama_sayilir(): void
    {
        config(['services.yonlendirici_anlamsal' => false]);
        $yonetici = $this->kullanici('yonetici');

        $this->actingAs($yonetici)->get(route('admin.yonlendirici', ['q' => 'zzzzqx']))->assertOk();
        $this->actingAs($yonetici)->get(route('admin.yonlendirici', ['q' => 'zzzzqx']))->assertOk();

        $this->assertSame(2, (int) KacirilanArama::where('sorgu', 'zzzzqx')->value('sayac'));
        $this->actingAs($yonetici)->get(route('admin.yonlendirici.kacirilanlar'))->assertOk()->assertSee('zzzzqx');
    }

    public function test_bulunan_arama_kaydedilmez(): void
    {
        config(['services.yonlendirici_anlamsal' => false]);

        $this->actingAs($this->kullanici('yonetici'))->get(route('admin.yonlendirici', ['q' => 'kosgeb']))->assertOk();

        $this->assertSame(0, KacirilanArama::count());
    }

    public function test_yetki_ozeti_sadece_yoneticiye_acilir(): void
    {
        $this->actingAs($this->kullanici('yonetici'))->get(route('admin.yetki.ozet'))->assertOk()->assertSee('Projeler');
        $this->actingAs($this->kullanici('uzman'))->get(route('admin.yetki.ozet'))->assertForbidden();
    }

    public function test_sunum_verisi_calisir_ve_kopya_uretmez(): void
    {
        $this->seed(SunumVerisiSeeder::class);
        $this->seed(SunumVerisiSeeder::class);

        $this->assertSame(1, Project::where('title', 'Dijital Dönüşüm Destek Programı')->count());
        $this->assertGreaterThan(2, Project::count());
    }
}