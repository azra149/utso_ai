<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectContract;
use App\Models\Risk;
use App\Models\Task;
use App\Support\KalanGun;

class TakipServisi
{
    // Takip ekranlarında gösterilmeyen aşamalar
    public const ASAMA_DISI = ['Fikir', 'Ön değerlendirme', 'Red'];

    public const ASAMALAR = ['Planlama', 'Başvuru', 'Uygulama', 'Raporlama', 'Kapanış'];

    // 11 aşamalı proje durumunu, UTSO'nun istediği 5 aşamaya çevirir
    public function asama(Project $p): string
    {
        $s = $p->stage;

        if ($s === 'Tamamlandı') {
            return 'Kapanış';
        }
        if (in_array($s, ['Başvuruldu', 'Değerlendirmede', 'Revizyon / Açıklama Talebi'], true)) {
            return 'Başvuru';
        }
        if (in_array($s, ['Kabul', 'Sözleşme', 'Uygulama'], true)) {
            $k = KalanGun::hesapla($p->raporTarihi());

            return ($k !== null && $k <= 30) ? 'Raporlama' : 'Uygulama';
        }

        return 'Planlama';
    }

    // Birimin yaptığı son güncellemenin özeti (özet ekranında gösterilir)
    public function sonGuncelleme(Project $p): ?array
    {
        $t = Task::where('project_id', $p->id)->orderByDesc('updated_at')->first();

        return $t ? ['metin' => $t->title . ' → ' . $t->status, 'tarih' => $t->updated_at] : null;
    }

    public function projeDurumu(Project $p): array
    {
        if ($p->stage === 'Tamamlandı') {
            return ['etiket' => 'KAPANDI', 'sinif' => 'bg-secondary text-white', 'oncelik' => 3, 'nedenler' => [], 'toplam' => 0, 'tamam' => 0, 'ilerleme' => null];
        }

        $gorevler = Task::where('project_id', $p->id)->get();
        $acik = $gorevler->where('status', '!=', 'Tamamlandı')->filter(fn ($g) => $g->due_date);

        $geciken = $acik->filter(fn ($g) => KalanGun::hesapla($g->due_date) < 0)->count();
        $yaklasan = $acik->filter(function ($g) {
            $k = KalanGun::hesapla($g->due_date);

            return $k >= 0 && $k <= 7;
        })->count();

        $riskler = Risk::where('project_id', $p->id)->where('kind', 'Risk')->where('status', '!=', 'Kapandı')->get();
        $kritik = $riskler->where('score', '>=', 20)->count();
        $yuksek = $riskler->where('score', '>=', 10)->where('score', '<', 20)->count();

        $sozlesme = ProjectContract::where('project_id', $p->id)
            ->whereIn('status', ['İmzalandı', 'Yürürlükte'])
            ->whereNotNull('end_date')
            ->orderBy('end_date')
            ->first();
        $sozKalan = $sozlesme ? KalanGun::hesapla($sozlesme->end_date) : null;
        $raporKalan = KalanGun::hesapla($p->raporTarihi());

        $kirmizi = [];
        $sari = [];

        if ($geciken > 0) {
            $kirmizi[] = $geciken . ' faaliyet gecikti';
        }
        if ($raporKalan !== null && $raporKalan < 0) {
            $kirmizi[] = 'Rapor tarihi geçti';
        }
        if ($sozKalan !== null && $sozKalan < 0) {
            $kirmizi[] = 'Sözleşme süresi doldu';
        }
        if ($kritik > 0) {
            $kirmizi[] = $kritik . ' kritik risk açık';
        }

        if ($yaklasan > 0) {
            $sari[] = $yaklasan . ' faaliyet 7 gün içinde bitiyor';
        }
        if ($raporKalan !== null && $raporKalan >= 0 && $raporKalan <= 30) {
            $sari[] = 'Rapor ' . $raporKalan . ' gün sonra';
        }
        if ($sozKalan !== null && $sozKalan >= 0 && $sozKalan <= 30) {
            $sari[] = 'Sözleşme ' . $sozKalan . ' gün sonra bitiyor';
        }
        if ($yuksek > 0) {
            $sari[] = $yuksek . ' yüksek risk açık';
        }

        if ($kirmizi) {
            $gecikme = $geciken > 0 || ($raporKalan !== null && $raporKalan < 0) || ($sozKalan !== null && $sozKalan < 0);
            $etiket = $gecikme ? 'GECİKTİ' : 'KRİTİK RİSK';
            $sinif = 'bg-red text-white';
            $oncelik = 0;
        } elseif ($sari) {
            $etiket = 'DİKKAT';
            $sinif = 'bg-yellow text-dark';
            $oncelik = 1;
        } else {
            $etiket = 'YOLUNDA';
            $sinif = 'bg-green text-white';
            $oncelik = 2;
        }

        $toplam = $gorevler->count();
        $tamam = $gorevler->where('status', 'Tamamlandı')->count();

        return [
            'etiket'   => $etiket,
            'sinif'    => $sinif,
            'oncelik'  => $oncelik,
            'nedenler' => array_merge($kirmizi, $sari),
            'toplam'   => $toplam,
            'tamam'    => $tamam,
            'ilerleme' => $toplam > 0 ? (int) round($tamam / $toplam * 100) : null,
        ];
    }
}