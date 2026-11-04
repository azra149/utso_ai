<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Analysis;
use App\Models\KnowledgeBase;
use App\Services\DocumentTextExtractor;
use App\Services\LlmService;

/**
 * Ajan 3: Belgeden bütçe, faaliyet, risk ve partner bilgilerini çıkarır.
 * Sonuç sadece taslaktır; her madde belgedeki kaynak ifadesiyle doğrulanır.
 */
class DocumentAgentController extends Controller
{
    public function analyze(KnowledgeBase $knowledge, DocumentTextExtractor $okuyucu, LlmService $llm)
    {
        if (! $knowledge->file_path) {
            return back()->with('ai_hata', 'Bu kayıtta yüklenmiş bir dosya yok.');
        }

        try {
            $metin = $okuyucu->cikar($knowledge->file_path);
        } catch (\RuntimeException $e) {
            return back()->with('ai_hata', $e->getMessage());
        }

        $sonuc = $llm->json($this->prompt($knowledge, mb_substr($metin, 0, DocumentTextExtractor::MAX_KARAKTER)));

        if ($sonuc === null) {
            return back()->with('ai_hata', 'Yapay zeka şu an yanıt vermedi (limit dolmuş veya servis yoğun olabilir). Biraz sonra tekrar deneyin.');
        }

        $analiz = Analysis::create([
            'type'         => 'belge',
            'subject_type' => KnowledgeBase::class,
            'subject_id'   => $knowledge->id,
            'title'        => $knowledge->title . ' - belge analizi',
            'result'       => $this->temizle($sonuc, $metin),
            'model_used'   => $llm->sonModel,
            'status'       => 'Taslak',
            'created_by'   => auth()->id(),
        ]);

        return redirect()->route('admin.analyses.show', $analiz)
            ->with('success', 'Belge analizi taslağı hazırlandı. Lütfen belgeyle karşılaştırarak kontrol edin.');
    }

    public function show(Analysis $analysis)
    {
        abort_unless($analysis->type === 'belge', 404);

        return view('admin.analyses.belge', [
            'analiz' => $analysis,
            'belge'  => KnowledgeBase::find($analysis->subject_id),
            's'      => $analysis->result ?? [],
        ]);
    }

    private function prompt(KnowledgeBase $k, string $metin): string
    {
        return "Sen Uşak Ticaret ve Sanayi Odası Proje Departmanı için çalışan bir belge analiz yardımcısısın.\n"
            . "Aşağıdaki belge metninden bütçe, faaliyet, risk ve partner bilgilerini çıkar.\n\n"
            . "KURALLAR:\n"
            . "- Sadece belge metninde YAZAN bilgileri çıkar. Yazmayan hiçbir tutarı, tarihi, kişiyi, kurumu veya riski uydurma, tahmin etme.\n"
            . "- Her madde için 'kaynak' alanına belgeden BİREBİR kopyalanmış, en fazla 12 kelimelik bir ifade yaz. Belgeden kopyalayamıyorsan o maddeyi listeye ekleme.\n"
            . "- Bilgi belgede yoksa ilgili alanı null bırak, listeyi boş bırak ve 'eksik_bilgiler' listesine ekle.\n"
            . "- Tutarları sadece rakam olarak yaz (örn. 150000). Para birimini TRY, EUR veya USD olarak ver; emin değilsen null.\n"
            . "- Tarihleri YYYY-MM-DD biçiminde yaz; belgede yoksa null.\n"
            . "- 'olasilik' ve 'etki' alanları yalnızca Düşük, Orta, Yüksek veya null olabilir.\n"
            . "- Her liste en fazla 10 madde olsun. Türkçe yaz.\n"
            . "- Sadece şu JSON biçiminde cevap ver:\n"
            . '{"butce":{"toplam":null,"para_birimi":null,"kaynak":null,"kalemler":[{"kalem":"...","tutar":0,"kaynak":"..."}]},'
            . '"faaliyetler":[{"baslik":"...","aciklama":"...","baslangic":null,"bitis":null,"butce":null,"kaynak":"..."}],'
            . '"riskler":[{"baslik":"...","aciklama":"...","olasilik":null,"etki":null,"onlem":null,"kaynak":"..."}],'
            . '"partnerler":[{"ad":"...","ulke":null,"rol":null,"kaynak":"..."}],'
            . '"eksik_bilgiler":["..."]}' . "\n\n"
            . 'BELGE ADI: ' . $k->title . "\n"
            . 'KATEGORİ: ' . $k->category . "\n\n"
            . "BELGE METNİ:\n" . $metin;
    }

    // ---------- Doğrulama yardımcıları (KURAL kısmı) ----------

    private function norm(string $s): string
    {
        $s = mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $s), 'UTF-8');

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s));
    }

    // Kaynak ifadesi belgede gerçekten geçiyor mu?
    private function kaynakVar(string $kaynak, string $normMetin): bool
    {
        $k = $this->norm($kaynak);

        return mb_strlen($k) >= 6 && str_contains($normMetin, $k);
    }

    // Tutar belgede geçiyor mu? (150.000 / 150,000 / 150 000 / 150000)
    private function sayiVar($sayi, string $ham): bool
    {
        if (! is_numeric($sayi)) {
            return false;
        }
        $n = (float) $sayi;
        $adaylar = [
            number_format($n, 0, ',', '.'), number_format($n, 0, '.', ','),
            number_format($n, 0, '', ' '), (string) (int) $n,
            number_format($n, 2, ',', '.'), number_format($n, 2, '.', ','),
        ];
        foreach ($adaylar as $a) {
            if (str_contains($ham, $a)) {
                return true;
            }
        }

        return false;
    }

    private function metin($deger, int $uzunluk): string
    {
        return is_scalar($deger) ? mb_substr(trim((string) $deger), 0, $uzunluk) : '';
    }

    private function sayi($deger): ?float
    {
        return is_numeric($deger) ? (float) $deger : null;
    }

    private function tarih($deger): ?string
    {
        if (is_string($deger) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $deger, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $deger;
        }

        return null;
    }

    private function seviye($deger): ?string
    {
        return in_array($deger, ['Düşük', 'Orta', 'Yüksek'], true) ? $deger : null;
    }

    private function liste($deger, callable $isle, int $max = 10): array
    {
        $sonuc = [];
        foreach (is_array($deger) ? $deger : [] as $x) {
            if (! is_array($x)) {
                continue;
            }
            $madde = $isle($x);
            if ($madde !== null) {
                $sonuc[] = $madde;
            }
            if (count($sonuc) >= $max) {
                break;
            }
        }

        return $sonuc;
    }

    // Modelin cevabını doğrular ve kaydedilecek biçime getirir
    private function temizle(array $s, string $metin): array
    {
        $norm = $this->norm($metin);
        $ham  = str_replace("\xC2\xA0", ' ', $metin);

        $b = is_array($s['butce'] ?? null) ? $s['butce'] : [];
        $toplam = $this->sayi($b['toplam'] ?? null);
        $bKaynak = $this->metin($b['kaynak'] ?? '', 200);
        $para = in_array($b['para_birimi'] ?? null, ['TRY', 'EUR', 'USD'], true) ? $b['para_birimi'] : null;

        $kalemler = $this->liste($b['kalemler'] ?? [], function ($x) use ($norm, $ham) {
            $ad = $this->metin($x['kalem'] ?? '', 200);
            if ($ad === '') {
                return null;
            }
            $tutar = $this->sayi($x['tutar'] ?? null);
            $kaynak = $this->metin($x['kaynak'] ?? '', 200);

            return [
                'kalem'      => $ad,
                'tutar'      => $tutar,
                'kaynak'     => $kaynak,
                'dogrulandi' => $this->kaynakVar($kaynak, $norm) && ($tutar === null || $this->sayiVar($tutar, $ham)),
            ];
        }, 15);

        $faaliyetler = $this->liste($s['faaliyetler'] ?? [], function ($x) use ($norm, $ham) {
            $baslik = $this->metin($x['baslik'] ?? '', 200);
            if ($baslik === '') {
                return null;
            }
            $butce = $this->sayi($x['butce'] ?? null);
            $kaynak = $this->metin($x['kaynak'] ?? '', 200);

            return [
                'baslik'     => $baslik,
                'aciklama'   => $this->metin($x['aciklama'] ?? '', 600),
                'baslangic'  => $this->tarih($x['baslangic'] ?? null),
                'bitis'      => $this->tarih($x['bitis'] ?? null),
                'butce'      => $butce,
                'kaynak'     => $kaynak,
                'dogrulandi' => $this->kaynakVar($kaynak, $norm) && ($butce === null || $this->sayiVar($butce, $ham)),
            ];
        });

        $riskler = $this->liste($s['riskler'] ?? [], function ($x) use ($norm) {
            $baslik = $this->metin($x['baslik'] ?? '', 200);
            if ($baslik === '') {
                return null;
            }
            $kaynak = $this->metin($x['kaynak'] ?? '', 200);

            return [
                'baslik'     => $baslik,
                'aciklama'   => $this->metin($x['aciklama'] ?? '', 600),
                'olasilik'   => $this->seviye($x['olasilik'] ?? null),
                'etki'       => $this->seviye($x['etki'] ?? null),
                'onlem'      => $this->metin($x['onlem'] ?? '', 400),
                'kaynak'     => $kaynak,
                'dogrulandi' => $this->kaynakVar($kaynak, $norm),
            ];
        });

        $partnerler = $this->liste($s['partnerler'] ?? [], function ($x) use ($norm) {
            $ad = $this->metin($x['ad'] ?? '', 200);
            if ($ad === '') {
                return null;
            }
            $kaynak = $this->metin($x['kaynak'] ?? '', 200);

            return [
                'ad'         => $ad,
                'ulke'       => $this->metin($x['ulke'] ?? '', 80),
                'rol'        => $this->metin($x['rol'] ?? '', 120),
                'kaynak'     => $kaynak,
                'dogrulandi' => $this->kaynakVar($kaynak, $norm),
            ];
        });

        $eksik = [];
        foreach (is_array($s['eksik_bilgiler'] ?? null) ? $s['eksik_bilgiler'] : [] as $e) {
            $m = $this->metin($e, 300);
            if ($m !== '') {
                $eksik[] = $m;
            }
            if (count($eksik) >= 10) {
                break;
            }
        }

        return [
            'butce' => [
                'toplam'      => $toplam,
                'para_birimi' => $para,
                'kaynak'      => $bKaynak,
                'dogrulandi'  => $toplam !== null && $this->kaynakVar($bKaynak, $norm) && $this->sayiVar($toplam, $ham),
                'kalemler'    => $kalemler,
            ],
            'faaliyetler'    => $faaliyetler,
            'riskler'        => $riskler,
            'partnerler'     => $partnerler,
            'eksik_bilgiler' => $eksik,
            'metin_uzunlugu' => mb_strlen($metin),
        ];
    }
}