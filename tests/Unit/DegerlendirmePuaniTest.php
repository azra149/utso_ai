<?php

namespace Tests\Unit;

use App\Models\Evaluation;
use PHPUnit\Framework\TestCase;

class DegerlendirmePuaniTest extends TestCase
{
    // İlk $evet kriter Evet, sonraki $kismen kriter Kısmen, kalanı Hayır
    private function cevaplar(int $evet, int $kismen): array
    {
        $cevaplar = [];
        $sira = 0;
        foreach (array_keys(Evaluation::CRITERIA) as $anahtar) {
            if ($sira < $evet) {
                $cevaplar[$anahtar] = 'Evet';
            } elseif ($sira < $evet + $kismen) {
                $cevaplar[$anahtar] = 'Kısmen';
            } else {
                $cevaplar[$anahtar] = 'Hayır';
            }
            $sira++;
        }

        return $cevaplar;
    }

    public function test_on_bes_kriter_vardir(): void
    {
        $this->assertCount(15, Evaluation::CRITERIA);
    }

    public function test_hepsi_evet_ise_yuz_puan_ve_go(): void
    {
        $sonuc = Evaluation::calculate($this->cevaplar(15, 0));

        $this->assertSame(100, $sonuc['score']);
        $this->assertSame('GO', $sonuc['suggestion']);
    }

    public function test_hepsi_kismen_ise_elli_puan_ve_revizyon(): void
    {
        $sonuc = Evaluation::calculate($this->cevaplar(0, 15));

        $this->assertSame(50, $sonuc['score']);
        $this->assertSame('Revizyon / İleri Analiz', $sonuc['suggestion']);
    }

    public function test_hepsi_hayir_ise_sifir_puan_ve_nogo(): void
    {
        $sonuc = Evaluation::calculate($this->cevaplar(0, 0));

        $this->assertSame(0, $sonuc['score']);
        $this->assertSame('NO-GO', $sonuc['suggestion']);
    }

    public function test_uygun_basvuru_sahibi_degilse_puan_yuksek_olsa_da_nogo(): void
    {
        $cevaplar = $this->cevaplar(15, 0);
        $cevaplar['c1'] = 'Hayır';

        $sonuc = Evaluation::calculate($cevaplar);

        $this->assertSame(93, $sonuc['score']);
        $this->assertSame('NO-GO', $sonuc['suggestion']);
    }

    public function test_yetmis_bes_siniri(): void
    {
        $uzerinde = Evaluation::calculate($this->cevaplar(8, 7)); // 23/30
        $altinda = Evaluation::calculate($this->cevaplar(7, 8));  // 22/30

        $this->assertSame(77, $uzerinde['score']);
        $this->assertSame('GO', $uzerinde['suggestion']);
        $this->assertSame(73, $altinda['score']);
        $this->assertSame('Revizyon / İleri Analiz', $altinda['suggestion']);
    }

    public function test_elli_siniri(): void
    {
        $altinda = Evaluation::calculate($this->cevaplar(0, 14)); // 14/30

        $this->assertSame(47, $altinda['score']);
        $this->assertSame('NO-GO', $altinda['suggestion']);
    }

    public function test_cevaplanmayan_kriter_hayir_sayilir(): void
    {
        $sonuc = Evaluation::calculate([]);

        $this->assertSame(0, $sonuc['score']);
        $this->assertSame('NO-GO', $sonuc['suggestion']);
    }
}