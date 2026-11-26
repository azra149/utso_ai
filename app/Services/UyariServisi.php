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
            ->whereDate('deadline', '<=', $bugun->copy()->addDays(14)->toDateString())
            ->orderBy('deadline')
            ->take(8)
            ->get();

        foreach ($fonlar as $f) {
            $maddeler[] = 'Fon çağrısı kapanıyor: ' . $f->title . ' - son başvuru ' . Carbon::parse($f->deadline)->format('d.m.Y');
        }

        // 4) Radar: 7 gün içinde kapanan çağrı sayısı
        $radar = ExternalCall::whereNotNull('deadline')
            ->whereDate('deadline', '>=', $bugun->toDateString())
            ->whereDate('deadline', '<=', $bugun->copy()->addDays(7)->toDateString())
            ->count();
        if ($radar > 0) {
            $maddeler[] = "Çağrı Radarı'nda {$radar} çağrının son başvuru tarihi 7 gün içinde.";
        }

        // 5) Yüksek puanlı açık riskler
        $risk = Risk::where('kind', 'Risk')->where('status', '!=', 'Kapandı')->where('score', '>=', 15)->count();
        if ($risk > 0) {
            $maddeler[] = "{$risk} yüksek puanlı açık risk var.";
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
