<?php

namespace App\Services;

/**
 * Anahtar kelime yönlendirici.
 * Seviye 1: sözlük eşleştirme. Seviye 2: yazım hatası toleransı.
 * Seviye 3 (isteğe bağlı): yapay zekâ ile anlamsal eşleştirme.
 * Kategori ve kelimeler resources/data/yonlendirme.json dosyasındadır.
 */
class YonlendiriciServisi
{
    // Tek başına anlam taşımayan genel sözcükler: kısmi/bulanık eşleşmede yanlış kategori getirmesin.
    // (Tam ifade eşleşmesi etkilenmez: "hibe", "destek", "yeşil dönüşüm" yine bulunur.)
    private const GENEL = ['proje', 'projesi', 'projeler', 'projeleri', 'destek', 'destegi', 'hibe', 'fon', 'cagri', 'programi', 'donusum'];

    public function kategoriler(): array
    {
        $yol = resource_path('data/yonlendirme.json');
        $veri = is_file($yol) ? json_decode((string) file_get_contents($yol), true) : [];

        return is_array($veri) ? $veri : [];
    }

    // Küçük harf, Türkçe karakterleri sadeleştir, noktalamayı at
    public function normalize(string $metin): string
    {
        $metin = strtr($metin, ['İ' => 'i', 'I' => 'i', 'ı' => 'i']);
        $metin = mb_strtolower($metin, 'UTF-8');
        $metin = strtr($metin, ['ç' => 'c', 'ğ' => 'g', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i', 'û' => 'u']);
        $metin = preg_replace('/[^a-z0-9+\s]/u', ' ', $metin);

        return trim(preg_replace('/\s+/', ' ', $metin));
    }

    /**
     * 'sozlukte' false ise kelime sözlükte bulunamamıştır (kayıt altına alınır).
     */
    public function ara(string $sorgu, bool $anlamsal = false): array
    {
        $q = $this->normalize($sorgu);
        $kelimeler = array_values(array_filter(explode(' ', $q), fn ($k) => mb_strlen($k) >= 2));

        if (mb_strlen($q) < 2) {
            return ['sorgu' => $sorgu, 'eslesenler' => [], 'oneriler' => [], 'sozlukte' => true];
        }

        $kategoriler = $this->kategoriler();
        $eslesenler = [];

        foreach ($kategoriler as $k) {
            $anahtarlar = $k['kelimeler'] ?? [];
            $s1 = $this->sozlukPuani($q, $kelimeler, $anahtarlar);
            $s2 = $this->bulanikPuani($kelimeler, $anahtarlar);
            $s3 = $this->anlamdasPuani($kelimeler, $k['anlamdas'] ?? []);
            $puan = max($s1, $s2, $s3);

            if ($puan >= 60) {
                $eslesenler[] = ['kategori' => $k, 'puan' => $puan, 'seviye' => $s1 >= 60 ? 1 : ($s2 >= 60 ? 2 : 4)];
            }
        }

        usort($eslesenler, fn ($a, $b) => $b['puan'] <=> $a['puan']);

        if ($eslesenler) {
            // En iyi eşleşmeye yakın olanları göster, zayıf ikinci derece eşleşmeleri ele
            $esik = $eslesenler[0]['puan'] - 15;
            $eslesenler = array_values(array_filter($eslesenler, fn ($e) => $e['puan'] >= $esik));

            return ['sorgu' => $sorgu, 'eslesenler' => $eslesenler, 'oneriler' => [], 'sozlukte' => true];
        }

        // Seviye 3: anlamsal eşleştirme (yapay zekâ). Cevap yalnızca bilinen kimliklerle sınırlıdır.
        if ($anlamsal) {
            $idler = $this->anlamsalIdler($sorgu, $kategoriler);

            if ($idler) {
                $harita = array_column($kategoriler, null, 'id');
                $bulunan = [];
                foreach ($idler as $sira => $id) {
                    $bulunan[] = ['kategori' => $harita[$id], 'puan' => 50 - $sira, 'seviye' => 3];
                }

                return ['sorgu' => $sorgu, 'eslesenler' => $bulunan, 'oneriler' => [], 'sozlukte' => false];
            }
        }

        // Eşleşme yok: en yakın 3 kategoriyi öner
        $oneriler = [];
        foreach ($kategoriler as $k) {
            $oneriler[] = ['kategori' => $k, 'puan' => $this->bulanikPuani($kelimeler, $k['kelimeler'] ?? [], true), 'seviye' => null];
        }
        usort($oneriler, fn ($a, $b) => $b['puan'] <=> $a['puan']);

        return ['sorgu' => $sorgu, 'eslesenler' => [], 'oneriler' => array_slice($oneriler, 0, 3), 'sozlukte' => false];
    }

    private function anlamsalIdler(string $sorgu, array $kategoriler): array
    {
        $gecerli = array_column($kategoriler, 'id');
        $liste = implode("\n", array_map(fn ($k) => $k['id'] . ': ' . $k['ad'] . ' - ' . $k['aciklama'], $kategoriler));
        $ifade = json_encode(mb_substr($sorgu, 0, 120), JSON_UNESCAPED_UNICODE);

        $prompt = "Bir ticaret odasının proje birimi için yönlendirme yapıyorsun.\n"
            . "Kullanıcının yazdığı ifade: {$ifade}\n\n"
            . "Kategoriler:\n{$liste}\n\n"
            . "İfadeye anlamca en uygun en fazla 3 kategori kimliğini seç. Uygun kategori yoksa boş liste ver. "
            . 'Sadece şu JSON biçiminde cevap ver: {"idler":["kimlik1","kimlik2"]}';

        try {
            $sonuc = app(LlmService::class)->json($prompt, fn ($j) => isset($j['idler']) && is_array($j['idler']));
        } catch (\Throwable $e) {
            return [];
        }

        $idler = array_values(array_intersect((array) ($sonuc['idler'] ?? []), $gecerli));

        return array_slice($idler, 0, 3);
    }

    private function sozlukPuani(string $q, array $kelimeler, array $anahtarlar): int
    {
        $en = 0;

        foreach ($anahtarlar as $a) {
            $a = $this->normalize($a);
            if ($a === '') {
                continue;
            }

            if ($q === $a) {
                $en = max($en, 100);
                continue;
            }

            if (str_contains(' ' . $q . ' ', ' ' . $a . ' ')) {
                $en = max($en, 95);
                continue;
            }

            $parcalar = explode(' ', $a);
            foreach ($kelimeler as $k) {
                if (in_array($k, self::GENEL, true)) {
                    continue;
                }

                if ($k === $a) {
                    $en = max($en, 90);
                } elseif (mb_strlen($k) >= 4 && in_array($k, $parcalar, true)) {
                    $en = max($en, 80);
                } elseif (mb_strlen($k) >= 4 && str_starts_with($a, $k)) {
                    $en = max($en, 70);
                }
            }
        }

        return $en;
    }

    private function bulanikPuani(array $kelimeler, array $anahtarlar, bool $gevsek = false): int
    {
        $en = 0;

        foreach ($kelimeler as $k) {
            if (mb_strlen($k) < 4 || in_array($k, self::GENEL, true)) {
                continue;
            }

            foreach ($anahtarlar as $a) {
                foreach (explode(' ', $this->normalize($a)) as $parca) {
                    if (mb_strlen($parca) < 4) {
                        continue;
                    }

                    // Yazım hatası genelde ilk harfte olmaz (geri/veri gibi yanlış eşleşmeleri önler)
                    if (! $gevsek && $k[0] !== $parca[0]) {
                        continue;
                    }

                    $uzaklik = levenshtein($k, $parca);
                    $esik = mb_strlen($parca) <= 5 ? 1 : 2;

                    if ($uzaklik <= $esik) {
                        $en = max($en, 80 - $uzaklik * 10);
                    } elseif ($gevsek) {
                        similar_text($k, $parca, $yuzde);
                        $en = max($en, (int) round($yuzde * 0.5));
                    }
                }
            }
        }

        return $en;
    }

    // Yerel anlamdaş eşleştirme (yapay zekâ gerektirmez): ifadedeki tüm sözcükler sorguda geçiyorsa eşleşir.
    // Örn. "yurt dışına satış yapmak istiyorum" -> Ticaret Bakanlığı
    private function anlamdasPuani(array $kelimeler, array $ifadeler): int
    {
        if (! $kelimeler || ! $ifadeler) {
            return 0;
        }

        foreach ($ifadeler as $ifade) {
            $parcalar = array_values(array_filter(explode(' ', $this->normalize($ifade))));
            if (! $parcalar) {
                continue;
            }

            $hepsi = true;
            foreach ($parcalar as $p) {
                $var = false;
                foreach ($kelimeler as $k) {
                    if ($k === $p || (mb_strlen($p) >= 5 && mb_strlen($k) >= 5 && (str_starts_with($k, $p) || str_starts_with($p, $k)))) {
                        $var = true;
                        break;
                    }
                }
                if (! $var) {
                    $hepsi = false;
                    break;
                }
            }

            if ($hepsi) {
                return 65;
            }
        }

        return 0;
    }
}
