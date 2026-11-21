<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demand;
use App\Models\Evaluation;
use App\Models\FundingCall;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Task;
use App\Services\LlmService;
use Illuminate\Http\Request;

/**
 * Ön değerlendirmedeki 15 kriteri yapay zekâ ile cevaplar.
 * Puan ve karar kuraldan (Evaluation::calculate) çıkar, yapay zekâ sadece cevap ve gerekçe üretir.
 */
class EvaluationAutoController extends Controller
{
    private const REHBER = [
        'c1'  => 'Çağrının “Uygun başvuru sahipleri” bilgisine bak. Oda, kamu kurumu veya sivil toplum kuruluşu başvurabiliyorsa Evet; açıkça dışlanıyorsa Hayır; bilgi yoksa Kısmen.',
        'c2'  => 'Proje fikrini ve ihtiyacı çağrının öncelikleriyle karşılaştır.',
        'c3'  => 'İhtiyaç bilgisindeki hedef grup ve beklenen etkiye bak.',
        'c4'  => 'Sektör, hedef grup ve beklenen etkiden bölgesel katkıyı değerlendir.',
        'c5'  => 'Hedef grubun sayısı ve niteliği açıkça tanımlanmış mı?',
        'c6'  => 'Kurum verilerindeki geçmiş program deneyimine ve aktif proje yüküne bak.',
        'c7'  => 'Kurum verilerindeki açık ve geciken faaliyet yüküne ve aktif proje sayısına bak.',
        'c8'  => 'Çağrının ortaklık şartlarına ve ortak havuzundaki kurum sayısına bak.',
        'c9'  => 'Çağrıdaki destek ve eş finansman oranına bak. Eş finansman gerekmiyorsa Evet.',
        'c10' => 'Çağrıdaki bütçe, destek üst sınırı ve süreye bak.',
        'c11' => 'Çağrının uygun giderlerine ve bütçe büyüklüğüne bak.',
        'c12' => 'Çağrının süresine ve raporlama gerekliliğine bak.',
        'c13' => 'Çağrının süresi, faaliyet türleri ve kurumun mevcut yüküyle uygulanabilirliği değerlendir.',
        'c14' => 'Proje fikrinin beklenen etkisine ve çağrıdaki sürdürülebilirlik beklentisine bak.',
        'c15' => 'Kurumsal görünürlük ve yeni hizmet potansiyeline bak.',
    ];

    public function kriterler(Request $request, LlmService $llm)
    {
        set_time_limit(180);

        $girdi = $request->validate([
            'project_title'   => 'required|string|max:255',
            'funding_call_id' => 'nullable|exists:funding_calls,id',
            'demand_id'       => 'nullable|exists:demands,id',
            'notes'           => 'nullable|string|max:3000',
        ], ['project_title.required' => 'Önce proje / fikir adını yazın.']);

        $cagri = ! empty($girdi['funding_call_id']) ? FundingCall::find($girdi['funding_call_id']) : null;
        $ihtiyac = ! empty($girdi['demand_id']) ? Demand::find($girdi['demand_id']) : null;

        $sonuc = $llm->json($this->prompt($girdi, $cagri, $ihtiyac));

        if ($sonuc === null) {
            return response()->json([
                'ok'    => false,
                'mesaj' => 'Yapay zekâ şu an yanıt vermedi (günlük limit dolmuş veya servis yoğun olabilir). Biraz sonra tekrar deneyin.',
            ], 503);
        }

        return response()->json($this->temizle($sonuc, $llm->sonModel));
    }

    private function metin($deger, int $uzunluk): string
    {
        return is_scalar($deger) ? mb_substr(trim((string) $deger), 0, $uzunluk) : '';
    }

    // Kurumun sistemdeki gerçek verileri (kapasite ve deneyim kanıtı)
    private function kurumVerisi(): string
    {
        $bugun = now()->toDateString();
        $aktif = Project::whereIn('stage', ['Kabul', 'Sözleşme', 'Uygulama'])->count();
        $hazirlanan = Project::where('stage', 'Hazırlanıyor')->count();
        $kabul = Project::whereIn('stage', ['Kabul', 'Sözleşme', 'Uygulama', 'Tamamlandı'])->count();
        $red = Project::where('stage', 'Red')->count();
        $acik = Task::whereIn('status', ['Yapılacak', 'Devam Ediyor'])->count();
        $geciken = Task::whereIn('status', ['Yapılacak', 'Devam Ediyor'])
            ->whereNotNull('due_date')->whereDate('due_date', '<', $bugun)->count();
        $ortak = Partner::count();
        $ulke = Partner::whereNotNull('country')->distinct()->count('country');
        $programlar = Project::whereNotNull('program')->where('program', '!=', 'Belirtilmemiş')
            ->distinct()->pluck('program')->take(10)->implode(', ');

        return '- Aktif proje sayısı: ' . $aktif . '; hazırlanan proje sayısı: ' . $hazirlanan . "\n"
            . '- Geçmiş başvuru sonuçları: ' . $kabul . ' kabul, ' . $red . " red\n"
            . '- Açık faaliyet sayısı: ' . $acik . ' (geciken: ' . $geciken . ")\n"
            . '- Ortak havuzu: ' . $ortak . ' kurum, ' . $ulke . " farklı ülke\n"
            . '- Daha önce yer alınan programlar: ' . ($programlar ?: 'kayıt yok') . "\n";
    }

    private function prompt(array $girdi, ?FundingCall $cagri, ?Demand $ihtiyac): string
    {
        $kriterler = '';
        foreach (Evaluation::CRITERIA as $k => $soru) {
            $kriterler .= $k . ': ' . $soru . ' | Nasıl bakılır: ' . self::REHBER[$k] . "\n";
        }

        $cagriMetni = "Bu değerlendirmeye bağlı bir fon çağrısı seçilmemiş.\n";
        if ($cagri) {
            $alanlar = [
                'Çağrı adı' => 'title', 'Kurum' => 'institution', 'Program' => 'program', 'Son başvuru' => 'deadline',
                'Toplam bütçe' => 'budget', 'Proje başına destek' => 'support_per_project', 'Destek oranı' => 'support_rate',
                'Eş finansman oranı' => 'cofinancing_rate', 'Süre' => 'duration',
                'Uygun başvuru sahipleri' => 'eligible_applicants', 'Ortaklık şartları' => 'partnership_requirements',
                'Öncelikler' => 'priorities', 'Uygun faaliyetler' => 'eligible_activities',
                'Uygun giderler' => 'eligible_costs', 'Üyelere fayda' => 'member_benefit', 'Açıklama' => 'description',
            ];
            $cagriMetni = '';
            foreach ($alanlar as $etiket => $alan) {
                $deger = trim((string) $cagri->{$alan});
                if ($deger !== '') {
                    $cagriMetni .= '- ' . $etiket . ': ' . mb_substr($deger, 0, 600) . "\n";
                }
            }
            if ($cagriMetni === '') {
                $cagriMetni = "Çağrı seçilmiş ama bilgi kartı boş.\n";
            }
        }

        $ihtiyacMetni = "Bu fikir bir ihtiyaç kaydına bağlı değil.\n";
        if ($ihtiyac) {
            $ihtiyacMetni = '';
            foreach (['İhtiyaç' => 'title', 'Kaynak' => 'source', 'Sektör' => 'sector', 'Hedef grup' => 'target_group',
                      'Öncelik' => 'priority', 'Beklenen etki' => 'expected_impact', 'Muhtemel fon' => 'potential_funding_source',
                      'Açıklama' => 'description'] as $etiket => $alan) {
                $deger = trim((string) $ihtiyac->{$alan});
                if ($deger !== '') {
                    $ihtiyacMetni .= '- ' . $etiket . ': ' . mb_substr($deger, 0, 500) . "\n";
                }
            }
        }

        return "Sen Uşak Ticaret ve Sanayi Odası Proje Departmanı için çalışan bir proje ön değerlendirme yardımcısısın.\n"
            . "Aşağıdaki 15 kriterin her birini 'Evet', 'Kısmen' veya 'Hayır' olarak cevapla.\n\n"
            . "KURALLAR:\n"
            . "- Sadece aşağıda verilen bilgileri kullan. Verilmeyen hiçbir tutarı, tarihi, kuralı veya olguyu uydurma.\n"
            . "- Her kriter için 'dayanak' alanına cevabı hangi bilgiye dayandırdığını kısaca yaz (örn. 'Çağrı: uygun başvuru sahipleri', 'Kurum verisi: 5 aktif proje').\n"
            . "- Dayanak gösteremiyorsan cevap 'Kısmen' olmalı ve dayanak olarak 'Bilgi yok' yazılmalı.\n"
            . "- 'Evet' sadece açık bir dayanak varsa verilir. 'Hayır' sadece bilgi açıkça olumsuzsa verilir.\n"
            . "- 'gerekce' en fazla 2 cümle olsun. Türkçe yaz.\n"
            . "- c1'den c15'e kadar bütün anahtarları döndür.\n"
            . "- Sadece şu JSON biçiminde cevap ver (c2...c15 de aynı yapıda olacak):\n"
            . "{\"kriterler\":{\"c1\":{\"cevap\":\"Evet\",\"gerekce\":\"...\",\"dayanak\":\"...\"}},\"ozet\":\"en fazla 3 cümle\",\"eksik_bilgiler\":[\"...\"]}\n\n"
            . "PROJE / FİKİR ADI: " . $girdi['project_title'] . "\n"
            . "DEĞERLENDİRME NOTLARI: " . (! empty($girdi['notes']) ? mb_substr($girdi['notes'], 0, 800) : 'Yok') . "\n\n"
            . "İHTİYAÇ BİLGİSİ:\n" . $ihtiyacMetni . "\n"
            . "FON ÇAĞRISI BİLGİLERİ:\n" . $cagriMetni . "\n"
            . "KURUM VERİLERİ (sistemden alınan gerçek sayılar):\n" . $this->kurumVerisi() . "\n"
            . "KRİTERLER:\n" . $kriterler;
    }

    // Modelin cevabını doğrular, dayanaksız cevapları düşürür, puan ve kararı kuraldan hesaplar
    private function temizle(array $s, ?string $model): array
    {
        $kriterler = [];
        $cevaplar = [];
        $dusurulen = 0;

        foreach (array_keys(Evaluation::CRITERIA) as $k) {
            $x = is_array($s['kriterler'][$k] ?? null) ? $s['kriterler'][$k] : [];
            $cevap = $this->metin($x['cevap'] ?? '', 12);
            $gerekce = $this->metin($x['gerekce'] ?? '', 400);
            $dayanak = $this->metin($x['dayanak'] ?? '', 200);
            $dusuruldu = false;

            if (! isset(Evaluation::ANSWERS[$cevap])) {
                $cevap = null;
            }

            $kanitsiz = $dayanak === '' || str_contains(mb_strtolower($dayanak, 'UTF-8'), 'bilgi yok');
            if ($cevap === 'Evet' && $kanitsiz) {
                $cevap = 'Kısmen';
                $dusuruldu = true;
            }
            if ($k === 'c1' && $cevap === 'Hayır' && $kanitsiz) {
                $cevap = 'Kısmen';
                $dusuruldu = true;
            }
            if ($dusuruldu) {
                $dusurulen++;
            }

            $cevaplar[$k] = $cevap;
            $kriterler[$k] = ['cevap' => $cevap, 'gerekce' => $gerekce, 'dayanak' => $dayanak, 'dusuruldu' => $dusuruldu];
        }

        $tamam = ! in_array(null, $cevaplar, true);
        $hesap = $tamam ? Evaluation::calculate($cevaplar) : null;
        $ozet = $this->metin($s['ozet'] ?? '', 600);

        $eksik = [];
        foreach (is_array($s['eksik_bilgiler'] ?? null) ? $s['eksik_bilgiler'] : [] as $m) {
            $m = $this->metin($m, 200);
            if ($m !== '') {
                $eksik[] = $m;
            }
            if (count($eksik) >= 6) {
                break;
            }
        }

        $gerekceMetni = null;
        if ($hesap) {
            $say = ['Evet' => 0, 'Kısmen' => 0, 'Hayır' => 0];
            foreach ($cevaplar as $c) {
                $say[$c]++;
            }
            $gerekceMetni = 'Yapay zekâ ön değerlendirmesi: ' . ($ozet !== '' ? $ozet . ' ' : '')
                . 'Puan: ' . $hesap['score'] . '/100 (Evet ' . $say['Evet'] . ', Kısmen ' . $say['Kısmen'] . ', Hayır ' . $say['Hayır'] . '). '
                . 'Karar kuralı: 75 ve üzeri GO, 50-74 Revizyon / İleri Analiz, 50 altı NO-GO; uygun başvuru sahibi değilse NO-GO. '
                . 'Sonuç: ' . $hesap['suggestion'] . '.';
        }

        return [
            'ok'             => true,
            'model'          => $model,
            'kriterler'      => $kriterler,
            'tamam'          => $tamam,
            'puan'           => $hesap['score'] ?? null,
            'karar'          => $hesap['suggestion'] ?? null,
            'ozet'           => $ozet,
            'gerekce_metni'  => $gerekceMetni,
            'eksik_bilgiler' => $eksik,
            'dusurulen'      => $dusurulen,
        ];
    }
}