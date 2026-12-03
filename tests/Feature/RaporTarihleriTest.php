<?php

namespace Tests\Feature;

use Tests\YonetimTestCase;

class RaporTarihleriTest extends YonetimTestCase
{
    public function test_en_yakin_rapor_tarihi_secilir(): void
    {
        $p = $this->proje([
            'stage' => 'Uygulama',
            'next_report_date' => now()->addDays(40)->toDateString(),
            'interim_report_date' => now()->addDays(10)->toDateString(),
            'final_report_date' => now()->addDays(200)->toDateString(),
        ]);

        $this->assertSame(now()->addDays(10)->toDateString(), $p->raporTarihi());
    }

    public function test_tarih_yoksa_null_doner(): void
    {
        $this->assertNull($this->proje()->raporTarihi());
    }
}
