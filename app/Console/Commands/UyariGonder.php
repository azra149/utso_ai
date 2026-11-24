<?php

namespace App\Console\Commands;

use App\Models\Evaluation;
use App\Models\ExternalCall;
use App\Models\FundingCall;
use App\Models\Project;
use App\Models\ProjectGate;
use App\Models\Risk;
use App\Models\Task;
use App\Models\User;
use App\Notifications\GunlukUyari;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class UyariGonder extends Command
{
    protected $signature = 'uyari:gonder {--zorla : Bugün zaten gönderilmiş olsa da tekrar gönder}';

    protected $description = 'Geciken işler, yaklaşan son başvurular ve onay bekleyen konular için günlük uyarı özeti hazırlar';

    public function handle(): int
    {
        $bugun = Carbon::today();
        $ortak = [];

        // 1) Geciken faaliyetler
        $geciken = Task::with('project')
            ->whereNotNull('due_date')
            ->where('status', '!=', 'Tamamlandı')
            ->whereDate('due_date', '<', $bugun->toDateString())
            ->orderBy('due_date')
            ->get();

        foreach ($geciken->take(8) as $t) {
            $ortak[] = 'Geciken faaliyet: ' . $t->title . ' (' . optional($t->project)->title . ') - bitiş ' . Carbon::parse($t->due_date)->format('d.m.Y');
        }
        if ($geciken->count() > 8) {
            $ortak[] = '... ve ' . ($geciken->count() - 8) . ' geciken faaliyet daha.';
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
            $ortak[] = 'Yaklaşan faaliyet: ' . $t->title . ' (' . optional($t->project)->title . ') - bitiş ' . Carbon::parse($t->due_date)->format('d.m.Y');
        }

        // 3) 14 gün içinde kapanacak, Fon havuzundaki çağrılar
        $fonlar = FundingCall::whereNotNull('deadline')
            ->whereDate('deadline', '>=', $bugun->toDateString())
            ->whereDate('deadline', '<=', $bugun->copy()->addDays(14)->toDateString())
            ->orderBy('deadline')
            ->take(8)
            ->get();

        foreach ($fonlar as $f) {
            $ortak[] = 'Fon çağrısı kapanıyor: ' . $f->title . ' - son başvuru ' . Carbon::parse($f->deadline)->format('d.m.Y');
        }

        // 4) Radar: 7 gün içinde kapanan çağrı sayısı
        $radar = ExternalCall::whereNotNull('deadline')
            ->whereDate('deadline', '>=', $bugun->toDateString())
            ->whereDate('deadline', '<=', $bugun->copy()->addDays(7)->toDateString())
            ->count();
        if ($radar > 0) {
            $ortak[] = "Çağrı Radarı'nda {$radar} çağrının son başvuru tarihi 7 gün içinde.";
        }

        // 5) Yüksek puanlı açık riskler
        $risk = Risk::where('kind', 'Risk')->where('status', '!=', 'Kapandı')->where('score', '>=', 15)->count();
        if ($risk > 0) {
            $ortak[] = "{$risk} yüksek puanlı açık risk var.";
        }

        // Sadece yönetici ve süper yöneticiye gidecek maddeler
        $yonetici = [];

        $karar = Evaluation::where('approval_status', 'Onay Bekliyor')->count()
            + Project::where('design_status', 'Onay Bekliyor')->count()
            + ProjectGate::where('status', 'Onay Bekliyor')->count();
        if ($karar > 0) {
            $yonetici[] = "{$karar} konu onayınızı bekliyor.";
        }

        $rolsuz = User::doesntHave('roles')->count();
        if ($rolsuz > 0) {
            $yonetici[] = "{$rolsuz} yeni kullanıcı rol atanmasını bekliyor.";
        }

        $gonderilen = 0;

        foreach (User::role(['super-admin', 'yonetici', 'uzman'])->get() as $kullanici) {
            $maddeler = $ortak;
            if ($kullanici->hasAnyRole(['super-admin', 'yonetici'])) {
                $maddeler = array_merge($maddeler, $yonetici);
            }

            if (empty($maddeler)) {
                continue;
            }

            if (! $this->option('zorla')
                && $kullanici->notifications()
                    ->where('type', GunlukUyari::class)
                    ->whereDate('created_at', $bugun->toDateString())
                    ->exists()) {
                continue;
            }

            try {
                $kullanici->notify(new GunlukUyari($maddeler, 'Günlük uyarı özeti - ' . $bugun->format('d.m.Y')));
                $gonderilen++;
            } catch (\Throwable $e) {
                $this->warn($kullanici->email . ' için uyarı gönderilemedi: ' . $e->getMessage());
            }
        }

        $this->info("{$gonderilen} kullanıcıya uyarı özeti gönderildi.");

        return self::SUCCESS;
    }
}
