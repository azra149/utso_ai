<?php

namespace App\Services;

use App\Models\AramaGecmisi;

/** Kişiye özel arama geçmişi. Kullanıcı kimliği her zaman oturumdan alınır. */
class AramaGecmisiServisi
{
    public function kaydet(string $terim): void
    {
        $terim = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $terim)), 0, 120);
        // Silme sonrası aynı sayfaya dönülünce silinen kelime tekrar kaydedilmesin
        if (session('gecmis_atla') || ! auth()->check() || mb_strlen($terim) < 2) {
            return;
        }

        // Geçmiş kaydedilemese bile arama çalışmaya devam etsin
        \App\Support\SemaOnar::yeniTablolar();

        try {
            $kayit = AramaGecmisi::firstOrNew([
                'user_id'         => auth()->id(),
                'normalized_term' => mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $terim)),
            ]);
            $kayit->term = $terim;
            $kayit->usage_count = $kayit->exists ? $kayit->usage_count + 1 : 1;
            $kayit->last_used_at = now();
            $kayit->save();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function liste(int $adet = 15)
    {
        try {
            return AramaGecmisi::where('user_id', auth()->id())
                ->orderByDesc('usage_count')->orderByDesc('last_used_at')->limit($adet)->get();
        } catch (\Throwable $e) {
            report($e);

            return collect();
        }
    }
}
