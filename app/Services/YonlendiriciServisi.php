<?php

namespace App\Services;

/**
 * Anahtar kelime yönlendirici.
 * Seviye 1: sözlük eşleştirme. Seviye 2: yazım hatası toleransı.
 * Kategori ve kelimeler resources/data/yonlendirme.json dosyasındadır.
 */
class YonlendiriciServisi
{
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

    public function ara(string $sorgu): array
    {
        $q = $this->normalize($sorgu);
        $kelimeler = array_values(array_filter(explode(' ', $q), fn ($k) => mb_strlen($k) >= 2));

        if (mb_strlen($q) < 2) {
            return ['sorgu' => $sorgu, 'eslesenler' => [], 'oneriler' => []];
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
                $eslesenler[] = ['kategori' => $k, 'puan' => $puan, 'seviye' => $s1 >= 60 ? 1 : ($s2 >= 60 ? 2 : 3)];
            }
        }

        usort($eslesenler, fn ($a, $b) => $b['puan'] <=> $a['puan']);

        if ($eslesenler) {
            return ['sorgu' => $sorgu, 'eslesenler' => $eslesenler, 'oneriler' => []];
        }

        // Eşleşme yok: en yakın 3 kategoriyi öner
        $oneriler = [];
        foreach ($kategoriler as $k) {
            $oneriler[] = ['kategori' => $k, 'puan' => $this->bulanikPuani($kelimeler, $k['kelimeler'] ?? [], true), 'seviye' => null];
        }
        usort($oneriler, fn ($a, $b) => $b['puan'] <=> $a['puan']);

        return ['sorgu' => $sorgu, 'eslesenler' => [], 'oneriler' => array_slice($oneriler, 0, 3)];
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
            if (mb_strlen($k) < 4) {
                continue;
            }

            foreach ($anahtarlar as $a) {
                foreach (explode(' ', $this->normalize($a)) as $parca) {
                    if (mb_strlen($parca) < 4) {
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

    // Seviye 3: anlamca yakın ifadeler (örn. "yurt dışına satış yapmak istiyorum" -> Ticaret Bakanlığı).
    // Yerel çalışır; ifadedeki tüm sözcükler sorguda geçiyorsa eşleşir.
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
