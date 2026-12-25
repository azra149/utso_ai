<?php

namespace App\Services;

use Illuminate\Support\Collection;

/** Bütçe filtreleme ve sıralama. Kesin işlem olduğu için yapay zekâya bırakılmaz. */
class CagriFiltre
{
    public const ALANLAR = ['support_max' => 'Destek üst limiti', 'total_budget' => 'Toplam proje bütçesi', 'support_rate' => 'Destek oranı (%)'];

    private const SAYI = '(\d+(?:[.,]\d+)*)';

    public static function tutar(string $sayi, string $birim = ''): int
    {
        $n = (float) str_replace(',', '.', str_replace('.', '', $sayi));

        return (int) round($n * ($birim === 'milyon' ? 1000000 : ($birim === 'bin' ? 1000 : 1)));
    }

    // Alan boşsa, metinde AÇIKÇA üst limit olarak yazılmış TL tutarı okunur; tahmin yapılmaz
    public function deger($cagri, string $alan): ?int
    {
        if ($cagri->{$alan} !== null) {
            return (int) $cagri->{$alan};
        }
        if ($alan !== 'support_max') {
            return null;
        }
        $m = mb_strtolower((string) $cagri->support_amount);
        $tutar = self::SAYI . '\s*(milyon|bin)?\s*(?:tl|₺|türk lirası)';
        if (preg_match('/(?:üst limit[i]?|azami|en fazla|en çok)\D{0,25}?' . $tutar . '/u', $m, $x)
            || preg_match('/' . $tutar . '(?:[\'’]?ye)?\s*kadar/u', $m, $x)) {
            return self::tutar($x[1], $x[2] ?? '');
        }

        return null;
    }

    /** "1 milyon altı", "500 bin ile 2 milyon arası", "en yüksek bütçeli" gibi istekleri ayrıştırır. */
    public function cozumle(string $soru): array
    {
        $s = mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $soru));
        $p = ['min' => null, 'max' => null, 'sirala' => null,
            'alan' => str_contains($s, 'toplam') ? 'total_budget' : (preg_match('/destek oran|hibe oran/u', $s) ? 'support_rate' : 'support_max')];

        if (preg_match('/en düşük|küçükten|artan|en az (?:bütçe|destek)/u', $s)) {
            $p['sirala'] = 'artan';
        } elseif (preg_match('/en yüksek|büyükten|azalan|en büyük|en çok|en fazla (?:bütçe|destek)/u', $s)) {
            $p['sirala'] = 'azalan';
        }

        // Birimsiz sayılar (yıl vb.) tutar sayılmaz
        $n = self::SAYI . '\s*(milyon|bin|tl)';
        $ara = self::SAYI . '\s*(milyon|bin|tl)?(?:\s*tl)?\s*(?:ile|-|–)\s*' . $n;
        if (preg_match('/' . $ara . '/u', $s, $x)) {
            $p['min'] = self::tutar($x[1], $x[2] ?: $x[4]);
            $p['max'] = self::tutar($x[3], $x[4]);

            return $p;
        }
        $ek = '(?:\s*tl)?(?:[\'’]?(?:den|dan|ye|ya|nin))?\s*';
        if (preg_match('/' . $n . $ek . '(?:altı|altında|den az|kadar)/u', $s, $x) || preg_match('/(?:en fazla|en çok)\s*' . $n . '/u', $s, $x)) {
            $p['max'] = self::tutar($x[1], $x[2]);
            $p['sirala'] = $p['sirala'] === 'azalan' && str_contains($x[0], 'en ') ? null : $p['sirala'];
        }
        if (preg_match('/' . $n . $ek . '(?:üstü|üzeri|üstünde|üzerinde|den fazla)/u', $s, $x) || preg_match('/en az\s*' . $n . '/u', $s, $x)) {
            $p['min'] = self::tutar($x[1], $x[2]);
        }

        return $p;
    }

    /** Bütçesi belirtilmeyenler sıfır sayılmaz: sıralamada sona gider, aralıkta dışarıda kalır. */
    public function uygula(Collection $cagrilar, array $p): Collection
    {
        $alan = isset(self::ALANLAR[$p['alan'] ?? '']) ? $p['alan'] : 'support_max';
        $min = $p['min'] ?? null;
        $max = $p['max'] ?? null;

        if ($min !== null || $max !== null) {
            $cagrilar = $cagrilar->filter(function ($c) use ($alan, $min, $max) {
                $d = $this->deger($c, $alan);

                return $d !== null && ($min === null || $d >= $min) && ($max === null || $d <= $max);
            });
        }
        if (empty($p['sirala'])) {
            return $cagrilar->values();
        }
        [$var, $yok] = $cagrilar->partition(fn ($c) => $this->deger($c, $alan) !== null);
        $var = $var->sortBy(fn ($c) => $this->deger($c, $alan), SORT_REGULAR, $p['sirala'] === 'azalan');

        return $var->values()->concat($yok->values());
    }
}
