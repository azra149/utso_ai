<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExternalCall;
use Illuminate\Http\Request;
use App\Services\LlmService;
use Illuminate\Support\Facades\Log;

class MatcherController extends Controller
{
    public function index()
    {
        return view(request()->routeIs('uye.*') ? 'uye.eslestirici' : 'admin.matcher.index', [
            'problem'  => '',
            'sonuclar' => null,
            'uyari'    => null,
            'toplam'   => ExternalCall::count(),
        ]);
    }

    public function match(Request $request, LlmService $llm)
    {
        $data = $request->validate(
            ['problem' => 'required|string|min:15|max:2000'],
            [
                'problem.required' => 'Lütfen problemi yazın.',
                'problem.min'      => 'Problemi biraz daha ayrıntılı yazın (en az 15 karakter).',
                'problem.max'      => 'Problem metni en fazla 2000 karakter olabilir.',
            ]
        );

        $problem = trim($data['problem']);

        // Kısa aramalar kişisel geçmişe yazılır (uzun problem metinleri değil)
        if (mb_strlen($problem) <= 120) {
            app(\App\Services\AramaGecmisiServisi::class)->kaydet($problem);
        }

        // 1) KURAL: süresi geçmiş çağrıları ele, kalanları kelime eşleşmesiyle puanla
        $adaylar = $this->adaylariBul($problem);

        $sonuclar = [];
        $uyari = null;

        if ($adaylar->isNotEmpty()) {
            // 2) Yapay zeka: önce yerel Ollama, olmazsa Gemini, o da olmazsa Groq (LlmService)
            $ai = $this->llmSirala($llm, $problem, $adaylar);

            if ($ai !== null) {
                Log::info('Eşleştirici: yapay zeka ' . count($ai) . ' sonuç döndürdü.');
                $byId = $adaylar->keyBy('id');
                foreach ($ai as $e) {
                    $id = (int) ($e['id'] ?? 0);
                    if (! $byId->has($id)) {
                        continue; // listede olmayan numara = uydurma, atla
                    }
                    $puan = max(0, min(100, (int) ($e['puan'] ?? 0)));
                    if ($puan < 30) {
                        continue;
                    }
                    $sonuclar[] = [
                        'call'    => $byId[$id],
                        'puan'    => $puan,
                        'gerekce' => trim((string) ($e['gerekce'] ?? '')) ?: 'Metinde belirtilmemiş',
                    ];
                }
                usort($sonuclar, fn ($a, $b) => $b['puan'] <=> $a['puan']);
                $sonuclar = array_slice($sonuclar, 0, 5);
            }

            // 3) Yapay zeka cevap vermediyse veya hiçbirini uygun bulmadıysa:
            //    kelime eşleşmesine göre en yakın çağrıları göster (yüzde puan uydurmadan)
            if (empty($sonuclar)) {
                $kokler = $this->kokler($problem);
                foreach ($adaylar->where('kural_puani', '>', 0)->take(5) as $c) {
                    $sonuclar[] = [
                        'call'    => $c,
                        'puan'    => null,
                        'gerekce' => $this->kuralGerekcesi($kokler, $c),
                    ];
                }

                if (! empty($sonuclar)) {
                    $uyari = $ai === null
                        ? 'Yapay zeka şu an yanıt vermedi (günlük limit dolmuş veya servis yoğun olabilir). Kelime eşleşmesine göre en yakın çağrılar listeleniyor.'
                        : 'Yapay zeka güçlü bir eşleşme bulamadı. Kelime eşleşmesine göre en yakın çağrılar listeleniyor; başvuru koşullarını resmî sayfadan kontrol edin.';
                }
            }
        }

        return view(request()->routeIs('uye.*') ? 'uye.eslestirici' : 'admin.matcher.index', [
            'problem'  => $problem,
            'sonuclar' => $sonuclar,
            'uyari'    => $uyari,
            'toplam'   => ExternalCall::count(),
        ]);
    }

    private function kucukHarf(string $s): string
    {
        return mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $s), 'UTF-8');
    }

    // Metindeki anlamlı kelimelerin ilk 4 harfi (Türkçe ekleri aşmak için basit kök).
    // Sonuç: ['kök' => 'asıl kelime']  (asıl kelime, gerekçede göstermek için saklanır)
    private function kokler(string $metin): array
    {
        $dur = ['için', 'ile', 'olan', 'gibi', 'daha', 'çok', 'fazla', 'ancak', 'veya', 'olarak',
                'kadar', 'sonra', 'önce', 'oluyor', 'olması', 'yapılan', 'istiyoruz', 'istiyor',
                'sorun', 'sorunu', 'problem', 'problemi', 'yüksek', 'düşük', 'bizim', 'firma', 'firmamız'];

        $kelimeler = preg_split('/[^\p{L}\p{N}]+/u', $this->kucukHarf($metin), -1, PREG_SPLIT_NO_EMPTY);
        $kokler = [];
        foreach ($kelimeler as $k) {
            if (mb_strlen($k) < 4 || in_array($k, $dur, true)) {
                continue;
            }
            $kok = mb_substr($k, 0, 4);
            if (! isset($kokler[$kok])) {
                $kokler[$kok] = $k;
            }
        }

        return $kokler;
    }

    // Çağrının aranacak metni (küçük harf): özet, anahtar kelimeler, uygunluk, tutar ve ham sayfa metni
    private function aramaMetni(ExternalCall $c): string
    {
        return $this->kucukHarf(
            $c->ai_keywords . ' ' . $c->ai_summary . ' ' . $c->eligible . ' ' . $c->support_amount
            . ' ' . mb_substr((string) $c->raw_content, 0, 4000)
        );
    }

    // Yapay zeka yokken gösterilen gerekçe: sadece gerçekten eşleşen kelimeleri söyler, başka iddia içermez
    private function kuralGerekcesi(array $kokler, ExternalCall $c): string
    {
        $baslik = $this->kucukHarf((string) $c->title);
        $metin  = $this->aramaMetni($c);

        $basliktaki = [];
        $metindeki  = [];
        foreach ($kokler as $kok => $kelime) {
            if (str_contains($baslik, $kok)) {
                $basliktaki[] = $kelime;
            } elseif (str_contains($metin, $kok)) {
                $metindeki[] = $kelime;
            }
        }

        $puan  = (int) ($c->kural_puani ?? 0);
        $duzey = $puan >= 6 ? 'yüksek' : ($puan >= 3 ? 'orta' : 'düşük');

        $parca = [];
        if ($basliktaki) {
            $parca[] = 'çağrı başlığında geçen: ' . implode(', ', array_slice($basliktaki, 0, 5));
        }
        if ($metindeki) {
            $parca[] = 'çağrı metninde geçen: ' . implode(', ', array_slice($metindeki, 0, 5));
        }

        return 'Kelime eşleşmesi (tahmini uyum: ' . $duzey . ', kural puanı: ' . $puan . ') — '
            . implode('; ', $parca) . '. Başvuru koşulları resmî sayfadan kontrol edilmelidir.';
    }

    private function kuralPuani(array $kokler, ExternalCall $c): int
    {
        $baslik = $this->kucukHarf((string) $c->title);
        $diger  = $this->aramaMetni($c);

        $puan = 0;
        foreach (array_keys($kokler) as $k) {
            $k = (string) $k;
            if (str_contains($baslik, $k)) {
                $puan += 3;
            } elseif (str_contains($diger, $k)) {
                $puan += 1;
            }
        }

        return $puan;
    }

    private function adaylariBul(string $problem)
    {
        $kokler = $this->kokler($problem);

        return ExternalCall::query()
            ->where(function ($w) {
                $w->whereNull('deadline')->orWhereDate('deadline', '>=', now()->toDateString());
            })
            ->get()
            ->map(function ($c) use ($kokler) {
                $c->setAttribute('kural_puani', $this->kuralPuani($kokler, $c));
                return $c;
            })
            ->sortByDesc('kural_puani')
            ->values()
            ->take(40);
    }

    // Yapay zeka özeti yoksa sayfanın ham metninden kısa bir özet çıkarır
    private function metinOzeti(ExternalCall $c, int $uzunluk): string
    {
        if (! empty($c->ai_summary)) {
            return mb_substr((string) $c->ai_summary, 0, $uzunluk);
        }

        $metin = (string) $c->raw_content;
        $metin = str_replace((string) $c->title, '', $metin);
        $metin = str_replace('KOSGEB T.C. Küçük ve Orta Ölçekli İşletmeleri Geliştirme ve Destekleme İdaresi Başkanlığı', '', $metin);
        $metin = trim((string) preg_replace('/\s+/u', ' ', $metin));

        return mb_substr($metin, 0, $uzunluk);
    }

    // Hem Gemini hem yedek LLM aynı talimatı kullanır. $kisa = true ise metinler kısaltılır.
    private function promptHazirla(string $problem, $adaylar, bool $kisa = false): string
    {
        $ozetUzunluk = $kisa ? 300 : 600;
        $uygunUzunluk = $kisa ? 120 : 200;

        $liste = '';
        foreach ($adaylar as $c) {
            $liste .= '[ID ' . $c->id . '] ' . $c->source . ' | ' . $c->title
                . ' | Özet: ' . $this->metinOzeti($c, $ozetUzunluk)
                . ' | Kimler başvurabilir: ' . mb_substr((string) $c->eligible, 0, $uygunUzunluk)
                . ' | Destek: ' . mb_substr((string) $c->support_amount, 0, 120)
                . ' | Son başvuru: ' . ($c->deadline ?: 'belirtilmemiş') . "\n";
        }

        return "Sen Uşak Ticaret ve Sanayi Odası Proje Departmanı için çalışan bir çağrı eşleştirme yardımcısısın.\n"
            . "KURALLAR:\n"
            . "- Sadece aşağıdaki ÇAĞRILAR listesindeki bilgileri kullan.\n"
            . "- Listede yazmayan hiçbir tutarı, tarihi, koşulu veya çağrıyı uydurma.\n"
            . "- Çağrı probleme uymuyorsa listeye alma.\n"
            . "- Bilgi yetersizse gerekçede 'Metinde belirtilmemiş' yaz.\n"
            . "- Yalnızca puanı 30 ve üzeri olanları, en fazla 5 tane döndür.\n"
            . "- Gerekçeyi Türkçe yaz.\n"
            . "- Sadece şu JSON biçiminde cevap ver: {\"eslesmeler\":[{\"id\":123,\"puan\":85,\"gerekce\":\"en fazla 2 cümle\"}]}\n"
            . "- Hiçbiri uymuyorsa {\"eslesmeler\":[]} döndür.\n\n"
            . "PROBLEM:\n" . $problem . "\n\nÇAĞRILAR:\n" . $liste;
    }

    // Modelin döndürdüğü metinden JSON'u çıkarıp "eslesmeler" listesini verir
    private function jsonCikar(string $metin): ?array
    {
        if (! preg_match('/\{.*\}/s', $metin, $m)) {
            return null;
        }
        $json = json_decode($m[0], true);

        return is_array($json['eslesmeler'] ?? null) ? $json['eslesmeler'] : null;
    }

    // Kural puanıyla ön elemeden geçen en iyi 15 aday LlmService'e gönderilir
    private function llmSirala(LlmService $llm, string $problem, $adaylar): ?array
    {
        $sonuc = $llm->json($this->promptHazirla($problem, $adaylar->take(15), true));

        return is_array($sonuc['eslesmeler'] ?? null) ? $sonuc['eslesmeler'] : null;
    }
}