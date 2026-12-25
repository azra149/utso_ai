<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Analysis;
use App\Models\Evaluation;
use App\Services\LlmService;

/**
 * Ajan 4: Ön değerlendirmenin etkilerini gerekçelendirir, GO / Revizyon / NO-GO önerir.
 * Öneri sadece taslaktır; karar ve onay insanda kalır.
 */
class EvaluationAiController extends Controller
{
    public function oner(Evaluation $evaluation, LlmService $llm)
    {
        $evaluation->load('fundingCall');

        if (empty($evaluation->criteria)) {
            return back()->with('ai_hata', 'Önce 15 kriteri doldurup değerlendirmeyi kaydedin.');
        }

        $kural = Evaluation::calculate($evaluation->criteria);
        $sonuc = $llm->json($this->prompt($evaluation, $kural));

        if ($sonuc === null) {
            return back()->with('ai_hata', 'Yapay zeka şu an yanıt vermedi (günlük limit dolmuş veya servis yoğun olabilir). Biraz sonra tekrar deneyin.');
        }

        Analysis::create([
            'type'         => 'go_oneri',
            'subject_type' => Evaluation::class,
            'subject_id'   => $evaluation->id,
            'title'        => $evaluation->project_title . ' - GO/NO-GO önerisi',
            'result'       => $this->temizle($sonuc, $evaluation, $kural),
            'model_used'   => $llm->sonModel,
            'status'       => 'Taslak',
            'created_by'   => auth()->id(),
        ]);

        return back()->with('success', 'Yapay zeka önerisi hazırlandı. Karar size aittir.');
    }

    private function prompt(Evaluation $e, array $kural): string
    {
        $kriterler = '';
        foreach (Evaluation::CRITERIA as $anahtar => $soru) {
            $kriterler .= '- ' . $soru . ' => ' . ($e->criteria[$anahtar] ?? 'Cevaplanmamış') . "\n";
        }

        $cagri = "Bu değerlendirmeye bağlı bir fon çağrısı seçilmemiş.\n";
        if ($e->fundingCall) {
            $alanlar = [
                'Çağrı adı'                 => 'title',
                'Kurum'                     => 'institution',
                'Program'                   => 'program',
                'Son başvuru'               => 'deadline',
                'Toplam bütçe'              => 'budget',
                'Proje başına destek'       => 'support_per_project',
                'Destek oranı'              => 'support_rate',
                'Eş finansman oranı'        => 'cofinancing_rate',
                'Süre'                      => 'duration',
                'Uygun başvuru sahipleri'   => 'eligible_applicants',
                'Ortaklık şartları'         => 'partnership_requirements',
                'Öncelikler'                => 'priorities',
                'Uygun faaliyetler'         => 'eligible_activities',
                'Uygun giderler'            => 'eligible_costs',
                'Açıklama'                  => 'description',
            ];
            $cagri = '';
            foreach ($alanlar as $etiket => $alan) {
                $deger = trim((string) $e->fundingCall->{$alan});
                if ($deger !== '') {
                    $cagri .= '- ' . $etiket . ': ' . mb_substr($deger, 0, 600) . "\n";
                }
            }
        }

        return "Sen Uşak Ticaret ve Sanayi Odası Proje Departmanı için çalışan bir proje ön değerlendirme yardımcısısın.\n"
            . "Aşağıdaki ön değerlendirme bilgilerine bakarak GO / Revizyon / NO-GO önerisi hazırla ve etkileri gerekçelendir.\n\n"
            . "KURALLAR:\n"
            . "- Sadece aşağıda verilen bilgileri kullan. Verilmeyen hiçbir tutarı, tarihi, kuralı veya olguyu uydurma.\n"
            . "- Bir konuda bilgi yoksa 'Bilgi yok' yaz ve bunu eksik_bilgiler listesine ekle.\n"
            . "- 'oneri' alanı yalnızca şu üç değerden biri olabilir: GO, Revizyon / İleri Analiz, NO-GO.\n"
            . "- 'TSO uygun başvuru sahibi midir?' sorusunun cevabı Hayır ise öneri mutlaka NO-GO olmalıdır.\n"
            . "- Cevabı kriter cevaplarına ve çağrı bilgilerine dayandır. Kural puanı ile farklı bir öneri veriyorsan nedenini ozet içinde açıkla.\n"
            . "- artilar: çağrı ve kriterlere göre olumlu yönler. eksiler: olumsuz yönler ve riskler; uygunluk koşulları, son tarih ve süre, gerekli belgeler, eş finansman/maliyet, kısıtlamalar ve uygulama zorluklarını incele.\n"
            . "- Her eksi için 'dayanak' alanına dayandığı çağrı alanını veya kriteri kısaca yaz; dayanağı yoksa 'Bilgi yok' yaz.\n"
            . "- Her liste en fazla 5 madde, her madde en fazla 2 cümle olsun. Türkçe yaz.\n"
            . "- Sadece şu JSON biçiminde cevap ver:\n"
            . "{\"oneri\":\"GO\",\"ozet\":\"en fazla 3 cümle\","
            . "\"etkiler\":[{\"alan\":\"Üyelere fayda | Bölgesel katkı | Kurumsal itibar | Sürdürülebilirlik\",\"degerlendirme\":\"Güçlü | Orta | Zayıf | Bilgi yok\",\"gerekce\":\"en fazla 2 cümle\"}],"
            . "\"artilar\":[\"...\"],\"eksiler\":[{\"tur\":\"Uygunluk | Başvuru koşulu | Tarih/Süre | Belge | Mali | Uygulama\",\"metin\":\"...\",\"dayanak\":\"...\"}],\"eksik_bilgiler\":[\"...\"],\"sonraki_adimlar\":[\"...\"]}\n\n"
            . "PROJE ADI: " . $e->project_title . "\n"
            . "DEĞERLENDİREN: " . $e->evaluator . "\n"
            . "KURAL PUANI (100 üzerinden): " . $kural['score'] . " | KURAL ÖNERİSİ: " . $kural['suggestion'] . "\n"
            . "DEĞERLENDİRME NOTLARI: " . (trim((string) $e->notes) !== '' ? mb_substr((string) $e->notes, 0, 800) : 'Yok') . "\n\n"
            . "15 KRİTER CEVAPLARI:\n" . $kriterler . "\n"
            . "FON ÇAĞRISI BİLGİLERİ:\n" . $cagri;
    }

    private function metin($deger, int $uzunluk): string
    {
        return is_scalar($deger) ? mb_substr(trim((string) $deger), 0, $uzunluk) : '';
    }

    private function liste($deger): array
    {
        if (! is_array($deger)) {
            return [];
        }

        $sonuc = [];
        foreach ($deger as $madde) {
            $m = $this->metin($madde, 400);
            if ($m !== '') {
                $sonuc[] = $m;
            }
            if (count($sonuc) >= 8) {
                break;
            }
        }

        return $sonuc;
    }

    // Modelin cevabını doğrular ve kaydedilecek biçime getirir
    private function temizle(array $s, Evaluation $e, array $kural): array
    {
        $oneri = $this->metin($s['oneri'] ?? '', 40);
        if (! in_array($oneri, Evaluation::DECISIONS, true)) {
            $oneri = $kural['suggestion'];
        }
        // Uygun başvuru sahibi değilse her zaman NO-GO
        if (($e->criteria['c1'] ?? null) === 'Hayır') {
            $oneri = 'NO-GO';
        }

        $etkiler = [];
        if (is_array($s['etkiler'] ?? null)) {
            foreach ($s['etkiler'] as $x) {
                if (! is_array($x)) {
                    continue;
                }
                $gerekce = $this->metin($x['gerekce'] ?? '', 500);
                if ($gerekce === '') {
                    continue;
                }
                $etkiler[] = [
                    'alan'          => $this->metin($x['alan'] ?? '', 80),
                    'degerlendirme' => $this->metin($x['degerlendirme'] ?? '', 30),
                    'gerekce'       => $gerekce,
                ];
                if (count($etkiler) >= 6) {
                    break;
                }
            }
        }

        $artilar = $this->liste($s['artilar'] ?? $s['guclu_yonler'] ?? []);

        $eksiler = [];
        $ham = $s['eksiler'] ?? $s['riskler'] ?? [];
        foreach (is_array($ham) ? $ham : [] as $x) {
            $x = is_array($x) ? $x : ['metin' => $x];
            $metin = $this->metin($x['metin'] ?? '', 400);
            if ($metin === '') {
                continue;
            }
            $eksiler[] = [
                'tur'     => $this->metin($x['tur'] ?? '', 40),
                'metin'   => $metin,
                'dayanak' => $this->metin($x['dayanak'] ?? '', 250),
            ];
            if (count($eksiler) >= 8) {
                break;
            }
        }

        return [
            'oneri'           => $oneri,
            'ozet'            => $this->metin($s['ozet'] ?? '', 800),
            'etkiler'         => $etkiler,
            'artilar'         => $artilar,
            'eksiler'         => $eksiler,
            'eksik_bilgiler'  => $this->liste($s['eksik_bilgiler'] ?? []),
            'sonraki_adimlar' => $this->liste($s['sonraki_adimlar'] ?? []),
            'kural_puani'     => $kural['score'],
            'kural_onerisi'   => $kural['suggestion'],
            'cagri'           => $e->fundingCall ? $e->fundingCall->title : null,
        ];
    }
}