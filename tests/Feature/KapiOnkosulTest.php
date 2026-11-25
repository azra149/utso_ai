<?php

namespace Tests\Feature;

use App\Models\ProjectGate;
use App\Support\Gates;
use Tests\YonetimTestCase;

class KapiOnkosulTest extends YonetimTestCase
{
    public function test_kalite_kapisi_icin_tasarim_onayi_gerekir(): void
    {
        $proje = $this->proje(['design_status' => 'Taslak']);
        $this->assertNotNull(Gates::onKosul($proje, 'kalite'));

        $proje->update(['design_status' => 'Onaylandı']);
        $this->assertNull(Gates::onKosul($proje->fresh(), 'kalite'));
    }

    public function test_baslangic_kapisi_icin_proje_kabul_edilmis_olmali(): void
    {
        $proje = $this->proje(['stage' => 'Hazırlanıyor']);
        $this->assertNotNull(Gates::onKosul($proje, 'kickoff'));

        $proje->update(['stage' => 'Kabul']);
        $this->assertNull(Gates::onKosul($proje->fresh(), 'kickoff'));
    }

    public function test_kapanis_kapisi_icin_proje_uygulamada_olmali(): void
    {
        $proje = $this->proje(['stage' => 'Hazırlanıyor']);
        $this->assertNotNull(Gates::onKosul($proje, 'kapanis'));

        $proje->update(['stage' => 'Uygulama']);
        $this->assertNull(Gates::onKosul($proje->fresh(), 'kapanis'));
    }

    public function test_kurumsallastirma_icin_kapanis_onaylanmis_olmali(): void
    {
        $proje = $this->proje(['stage' => 'Tamamlandı']);
        $this->assertNotNull(Gates::onKosul($proje, 'kurumsal'));

        ProjectGate::create(['project_id' => $proje->id, 'gate' => 'kapanis', 'items' => [], 'status' => 'Onaylandı']);
        $this->assertNull(Gates::onKosul($proje->fresh(), 'kurumsal'));
    }
}