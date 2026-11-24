<?php

namespace Tests\Unit;

use App\Models\ExternalCall;
use PHPUnit\Framework\TestCase;

class CagriDegilTest extends TestCase
{
    public function test_kurum_birimi_sayfalari_cagri_sayilmaz(): void
    {
        $this->assertTrue(ExternalCall::cagriDegil('Ticaret Bakanlığı', 'Destek Hizmetleri, Tasfiye İşleri ve Döner Sermaye Genel Müdürlüğü'));
        $this->assertTrue(ExternalCall::cagriDegil('İŞKUR', 'Destek Hizmetleri Dairesi...'));
        $this->assertTrue(ExternalCall::cagriDegil('İŞKUR', 'Dış İlişkiler ve Projeler...'));
        $this->assertTrue(ExternalCall::cagriDegil('Ticaret Bakanlığı', 'İlgili Kişi Başvuru Formu'));
        $this->assertTrue(ExternalCall::cagriDegil('İŞKUR', 'Resmi İstatistik Programı'));
    }

    public function test_gercek_cagrilar_silinmez(): void
    {
        $this->assertFalse(ExternalCall::cagriDegil('KOSGEB', 'KOBİ Teknoyatırım Destek Programı'));
        $this->assertFalse(ExternalCall::cagriDegil('AB - Horizon Europe', 'MSCA Doctoral Networks 2026'));
        $this->assertFalse(ExternalCall::cagriDegil('TÜBİTAK', '1507-KOBİ Ar-Ge Başlangıç Destek Programı 2026 yılı 2. Çağrısı Açıldı'));
    }
}
