<?php

namespace App\Services;

use App\Models\Evaluation;
use App\Models\ExternalCall;
use App\Models\FundingCall;
use App\Models\Project;
use App\Models\ProjectGate;
use App\Models\Risk;
use App\Models\Task;
use App\Models\User;
use App\Notifications\GunlukUyari;
use Illuminate\Support\Carbon;

/**
 * Günlük uyarı özetini hazırlar. Hem "php artisan uyari:gonder" komutu,
 * hem giriş yapıldığında, hem de Bildirimler sayfası bu sınıfı kullanır.
 */
class UyariServisi
{
    /**
     * @return string  gonderildi | zaten | bos | yetkisiz | hata
     */
    public function uret(User $kullanici, bool $zorla = false): string
    {
        if (! $kullanici->hasAnyRole(['super-admin', 'yonetici', 'uzman'])) {
            return 'yetkisiz';
        }

        $bugun = Carbon::today()->toDateString();

        $bugunku = $kullanici->notifications()
            ->where('type', GunlukUyari::class)
            ->whereDate('created_at', $bugun);

        if ($bugunku->exists()) {
            if (! $zorla) {
                return 'zaten';
            }
            $bugunku->delete();
        }

        $maddeler = $this->maddeler($kullanici);

        if (empty($maddeler)) {
            return 'bos';
        }

        try {
            $kullanici->notify(new GunlukUyari($maddeler, 'Günlük uyarı özeti - ' . Carbon::today()->format('d.m.Y')));
        } catch (\Throwable $e) {
            report($e);

            return 'hata';
        }

        return 'gonderildi';
    }

    public function maddeler(User $kullanici): array
    {
        $bugun = Carbon::today();
        $maddeler = [];

        // 1) Geciken faaliyetler
        $geciken = Task::with('project')
            ->whereNotNull('due_date')
            ->where('status', '!=', 'Tamamlandı')
            ->whereDate('due_date', '<', $bugun->toDateString())
            ->orderBy('due_date')
            ->get();

        foreach ($geciken->take(8) as $t) {
            $maddeler[] = 'Geciken faaliyet: ' . $t->title . ' (' . optional($t->project)->title . ') - bitiş ' . Carbon::parse($t->due_date)->format('d.m.Y');
        }
        if ($geciken->count() > 8) {
            $maddeler[] = '... ve ' . ($geciken->count() - 8) . ' geciken faaliyet daha.';
        }

        // 2) 3 gün içinde bitecek faaliyetler
        $yaklasan = Task::with('project')
            ->whereNotNull('due_date')
            ->where('status', '!=', 'Tamamlandı')
            ->whereDate('due_date', '>=', $bugun->toDateString())
            ->whereDate('due_date', '<=', $bugun->copy()->addDays(3)->toDateString())
            ->orderBy('due_date')
            ->get();

        foreach ($yaklasan->take(8) as $t) {
            $maddeler[] = 'Yaklaşan faaliyet: ' . $t->title . ' (' . optional($t->project)->title . ') - bitiş ' . Carbon::parse($t->due_date)->format('d.m.Y');
        }

        // 3) 14 gün içinde kapanacak, Fon havuzundaki çağrılar
        $fonlar = FundingCall::whereNotNull('deadline')
            ->whereDate('deadline', '>=', $bugun->toDateString())
            ->whereDate('deadline', '<=', $bugun->copy()->addDays(30)->toDateString())
            ->orderBy('deadline')
            ->take(8)
            ->get();

        foreach ($fonlar as $f) {
            $kalanF = \App\Support\KalanGun::hesapla($f->deadline);
            $etiketF = \App\Support\KalanGun::seviye($kalanF)[0] ?? 'BİLGİ';
            $maddeler[] = '[' . $etiketF . '] Fon çağrısı kapanıyor: ' . $f->title . ' - son başvuru ' . Carbon::parse($f->deadline)->format('d.m.Y') . ' (' . $kalanF . ' gün kaldı)';
        }

        // 4) Radar: 30 / 7 / 1 gün kala kapanan çağrı sayıları
        $radarSayi = fn (int $gun) => ExternalCall::whereNotNull('deadline')
            ->whereDate('deadline', '>=', $bugun->toDateString())
            ->whereDate('deadline', '<=', $bugun->copy()->addDays($gun)->toDateString())
            ->count();

        if (($r1 = $radarSayi(1)) > 0) {
            $maddeler[] = "[KRİTİK] Çağrı Radarı'nda {$r1} çağrının son başvuru günü bugün veya yarın.";
        }
        if (($r7 = $radarSayi(7)) > 0) {
            $maddeler[] = "[UYARI] Çağrı Radarı'nda {$r7} çağrının son başvuru tarihi 7 gün içinde.";
        }
        if (($r30 = $radarSayi(30)) > 0) {
            $maddeler[] = "[BİLGİ] Çağrı Radarı'nda {$r30} çağrının son başvuru tarihi 30 gün içinde.";
        }

        // 4b) Proje raporlama tarihleri: 30 / 7 / 1 gün kala
        $raporlar = Project::whereNotIn('stage', ['Tamamlandı', 'Red'])->get()
            ->filter(function ($p) {
                $k = \App\Support\KalanGun::hesapla($p->raporTarihi());

                return $k !== null && $k >= 0 && $k <= 30;
            })
            ->sortBy(fn ($p) => $p->raporTarihi())
            ->take(8);

        foreach ($raporlar as $r) {
            $kalanR = \App\Support\KalanGun::hesapla($r->raporTarihi());
            $etiketR = \App\Support\KalanGun::seviye($kalanR)[0] ?? 'BİLGİ';
            $maddeler[] = '[' . $etiketR . '] Rapor tarihi yaklaşıyor: ' . $r->title . ' - ' . Carbon::parse($r->raporTarihi())->format('d.m.Y') . ' (' . $kalanR . ' gün kaldı)';
        }
        // 5) Yüksek puanlı açık riskler
        $risk = Risk::where('kind', 'Risk')->where('status', '!=', 'Kapandı')->where('score', '>=', 15)->count();
        if ($risk > 0) {
            $maddeler[] = "{$risk} yüksek puanlı açık risk var.";
        }
        // Sözleşme: 30 gün içinde biten veya süresi dolmuş yürürlükteki sözleşmeler
        $sozlesmeler = \App\Models\ProjectContract::with('project')
            ->whereIn('status', ['İmzalandı', 'Yürürlükte'])
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<=', $bugun->copy()->addDays(30)->toDateString())
            ->orderBy('end_date')
            ->take(8)
            ->get();

        foreach ($sozlesmeler as $s) {
            $tarih = Carbon::parse($s->end_date);
            $maddeler[] = ($tarih->lt($bugun) ? 'Sözleşme süresi doldu: ' : 'Sözleşme bitiyor: ')
                . $s->kind . ' (' . optional($s->project)->title . ') - bitiş ' . $tarih->format('d.m.Y');
        }
        // Üyelerden gelen, henüz incelenmemiş ihtiyaç bildirimleri
        $uyeBekleyen = \Illuminate\Support\Facades\Schema::hasColumn('demands', 'user_id')
            ? \App\Models\Demand::whereNotNull('user_id')->where('status', 'Beklemede')->count()
            : 0;
        if ($uyeBekleyen > 0) {
            $maddeler[] = "{$uyeBekleyen} üye ihtiyaç bildirimi incelemenizi bekliyor (İhtiyaç & Talep Havuzu).";
        }

        // 6) Sadece yönetici ve süper yöneticiye: onay bekleyenler ve rol bekleyen kullanıcılar
        if ($kullanici->hasAnyRole(['super-admin', 'yonetici'])) {
            $karar = Evaluation::where('approval_status', 'Onay Bekliyor')->count()
                + Project::where('design_status', 'Onay Bekliyor')->count()
                + ProjectGate::where('status', 'Onay Bekliyor')->count();
            if ($karar > 0) {
                $maddeler[] = "{$karar} konu onayınızı bekliyor.";
            }

            $rolsuz = User::doesntHave('roles')->count();
            if ($rolsuz > 0) {
                $maddeler[] = "{$rolsuz} kayıt talebi rol atanmasını bekliyor (Yönetim > Kullanıcılar).";
            }
        }

        return $maddeler;
    }
}
