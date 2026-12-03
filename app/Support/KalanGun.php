<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Kalan gün hesabı ve 30 / 7 / 1 gün uyarı seviyeleri (renk + kısa metin birlikte).
 */
class KalanGun
{
    public static function hesapla($tarih): ?int
    {
        return $tarih ? (int) now()->startOfDay()->diffInDays(Carbon::parse($tarih)->startOfDay(), false) : null;
    }

    // [metin, css sınıfı] ya da 30 günden uzaksa null
    public static function seviye(?int $kalan): ?array
    {
        if ($kalan === null) {
            return null;
        }
        if ($kalan < 0) {
            return ['Süresi doldu', 'bg-secondary text-white'];
        }
        if ($kalan <= 1) {
            return ['KRİTİK', 'bg-red text-white'];
        }
        if ($kalan <= 7) {
            return ['UYARI', 'bg-orange text-white'];
        }
        if ($kalan <= 30) {
            return ['BİLGİ', 'bg-azure text-white'];
        }

        return null;
    }

    public static function rozet($tarih): string
    {
        $kalan = self::hesapla($tarih);
        if ($kalan === null) {
            return '';
        }

        $gun = $kalan < 0 ? abs($kalan) . ' gün önce bitti' : ($kalan === 0 ? 'Bugün son gün' : $kalan . ' gün kaldı');
        $s = self::seviye($kalan);

        if (! $s) {
            return '<span class="text-muted small">' . e($gun) . '</span>';
        }

        return '<span class="badge ' . $s[1] . '">' . e($s[0]) . ' · ' . e($gun) . '</span>';
    }
}