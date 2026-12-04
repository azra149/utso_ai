<?php

namespace Tests\Feature;

use App\Services\YonlendiriciServisi;
use App\Support\KalanGun;
use Tests\TestCase;

class YonlendiriciTest extends TestCase
{
    private function idler(string $sorgu): array
    {
        $sonuc = app(YonlendiriciServisi::class)->ara($sorgu);

        return array_map(fn ($s) => $s['kategori']['id'], $sonuc['eslesenler']);
    }

    public function test_sozluk_eslestirme(): void
    {
        $this->assertContains('kosgeb', $this->idler('KOSGEB'));
        $this->assertContains('ticaret', $this->idler('ihracat desteği'));
        $this->assertContains('tubitak', $this->idler('Tübitak'));
    }

    public function test_yazim_hatasi_toleransi(): void
    {
        $this->assertContains('kosgeb', $this->idler('kosgep'));
        $this->assertContains('erasmus', $this->idler('erasmuss'));
    }

    public function test_cakisan_kelime_birden_fazla_kategori_gosterir(): void
    {
        $idler = $this->idler('hibe');

        $this->assertContains('kosgeb', $idler);
        $this->assertContains('horizon', $idler);
        $this->assertGreaterThan(5, count($idler));
    }

    public function test_eslesme_yoksa_en_yakin_uc_oneri_verilir(): void
    {
        $sonuc = app(YonlendiriciServisi::class)->ara('zzzzqx');

        $this->assertSame([], $sonuc['eslesenler']);
        $this->assertCount(3, $sonuc['oneriler']);
    }

    public function test_kalan_gun_seviyeleri(): void
    {
        $this->assertSame('KRİTİK', KalanGun::seviye(1)[0]);
        $this->assertSame('UYARI', KalanGun::seviye(7)[0]);
        $this->assertSame('BİLGİ', KalanGun::seviye(30)[0]);
        $this->assertNull(KalanGun::seviye(31));
        $this->assertSame('Süresi doldu', KalanGun::seviye(-1)[0]);
    }

    public function test_anlamca_yakin_ifadeler_dogru_kategoriye_gider(): void
    {
        $this->assertContains('ticaret', $this->idler('yurt dışına satış yapmak istiyorum'));
        $this->assertContains('kosgeb', $this->idler('yeni iş kurmak istiyorum'));
        $this->assertContains('life', $this->idler('geri dönüşüm projesi'));
    }

    public function test_genel_sozcukler_yanlis_kategori_getirmez(): void
    {
        $this->assertSame(['ticaret'], $this->idler('ihracat desteği'));
        $this->assertSame(['life'], $this->idler('geri dönüşüm projesi'));
    }
}
