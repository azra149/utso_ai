<?php

namespace App\Console\Commands;

use App\Models\Evaluation;
use App\Models\FundingCall;
use App\Models\Project;
use App\Models\ProjectGate;
use App\Models\Risk;
use App\Models\Task;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DemoTowerData extends Command
{
    protected $signature = 'demo:tower {--temizle : Demo kayıtlarını siler} {--force : Yerel ortam dışında da çalıştırır}';

    protected $description = 'Yönetim Kontrol Merkezi panelini denemek için [DEMO] ön ekli örnek kayıtlar oluşturur veya siler';

    public function handle(): int
    {
        if (! app()->environment('local') && ! $this->option('force')) {
            $this->error('Bu komut sadece yerel ortamda çalışır.');

            return self::FAILURE;
        }

        if ($this->option('temizle')) {
            $this->temizle();
            $this->info('[DEMO] kayıtları silindi.');

            return self::SUCCESS;
        }

        if (Project::where('title', 'like', '[DEMO]%')->exists()) {
            $this->warn('Demo kayıtları zaten var. Silmek için: php artisan demo:tower --temizle');

            return self::FAILURE;
        }

        $this->olustur();
        $this->info('[DEMO] kayıtları oluşturuldu. Yönetim Kontrol Merkezi sayfasını yenileyin.');
        $this->line('Silmek için: php artisan demo:tower --temizle');

        return self::SUCCESS;
    }

    private function gun(int $n): string
    {
        return now()->addDays($n)->toDateString();
    }

    private function gerilet(string $tablo, int $id, int $gun): void
    {
        DB::table($tablo)->where('id', $id)->update(['updated_at' => now()->subDays($gun)]);
    }

    private function olustur(): void
    {
        // Proje A: uygulamada, faaliyetleri gecikenler ve yaklaşanlar var
        $a = Project::create([
            'title' => '[DEMO] Dijital Dönüşüm Danışmanlık Projesi', 'manager' => 'Demo Yönetici', 'program' => 'Demo Program',
            'budget' => 500000, 'currency' => 'TRY', 'stage' => 'Uygulama', 'role' => 'Proje Sahibi',
            'start_date' => $this->gun(-60), 'end_date' => $this->gun(25), 'design_status' => 'Onaylandı',
        ]);

        $gorevler = [
            ['Saha ziyaretleri', -6, 'Devam Ediyor', 40, 80000, 60000],
            ['Eğitim materyali hazırlığı', -2, 'Yapılacak', 0, 60000, 0],
            ['Ortak kurum toplantısı', 3, 'Devam Ediyor', 50, 30000, 12000],
            ['Ara rapor', 10, 'Yapılacak', 0, 20000, 0],
            ['Açılış etkinliği', -20, 'Tamamlandı', 100, 40000, 40000],
        ];
        foreach ($gorevler as [$ad, $bitis, $durum, $ilerleme, $plan, $harcanan]) {
            Task::create([
                'project_id' => $a->id, 'title' => '[DEMO] ' . $ad, 'assigned_to' => 'Demo Uzman',
                'start_date' => $this->gun($bitis - 20), 'due_date' => $this->gun($bitis),
                'progress' => $ilerleme, 'status' => $durum, 'planned_budget' => $plan, 'actual_spent' => $harcanan,
            ]);
        }

        $riskler = [
            ['Risk', 'Ortak kurumun geç belge teslimi', 4, 5, 20, 'Açık', 10],
            ['Risk', 'Kur dalgalanması', 3, 4, 12, 'Açık', 20],
            ['Sorun', 'Tedarikçi gecikmesi', 4, 3, 12, 'İzleniyor', 5],
        ];
        foreach ($riskler as [$tur, $ad, $olasilik, $etki, $puan, $durum, $gun]) {
            Risk::create([
                'project_id' => $a->id, 'kind' => $tur, 'title' => '[DEMO] ' . $ad,
                'probability' => $olasilik, 'impact' => $etki, 'score' => $puan,
                'responsible' => 'Demo Yönetici', 'due_date' => $this->gun($gun), 'status' => $durum,
            ]);
        }

        $kalite = ProjectGate::create(['project_id' => $a->id, 'gate' => 'kalite', 'items' => [], 'status' => 'Onay Bekliyor']);
        $this->gerilet('project_gates', $kalite->id, 4);

        // Proje B: bütçesi aşılan, bitiş tarihi geçmiş
        $b = Project::create([
            'title' => '[DEMO] Yeşil Üretim Projesi', 'manager' => 'Demo Yönetici', 'program' => 'Demo Program',
            'budget' => 100000, 'currency' => 'EUR', 'stage' => 'Sözleşme', 'role' => 'Proje Sahibi',
            'start_date' => $this->gun(-200), 'end_date' => $this->gun(-5), 'design_status' => 'Onaylandı',
        ]);
        Task::create([
            'project_id' => $b->id, 'title' => '[DEMO] Prototip geliştirme', 'assigned_to' => 'Demo Uzman',
            'start_date' => $this->gun(-40), 'due_date' => $this->gun(7),
            'progress' => 70, 'status' => 'Devam Ediyor', 'planned_budget' => 70000, 'actual_spent' => 105000,
        ]);
        $kickoff = ProjectGate::create(['project_id' => $b->id, 'gate' => 'kickoff', 'items' => [], 'status' => 'Onay Bekliyor']);
        $this->gerilet('project_gates', $kickoff->id, 9);

        // Proje C: tasarım onayı bekliyor
        $c = Project::create([
            'title' => '[DEMO] Eğitim Platformu Projesi', 'manager' => 'Demo Yönetici', 'program' => 'Demo Program',
            'budget' => 250000, 'currency' => 'TRY', 'stage' => 'Hazırlanıyor', 'role' => 'Proje Sahibi',
            'design_status' => 'Onay Bekliyor',
        ]);
        $this->gerilet('projects', $c->id, 6);

        // Havuzdaki çağrılar ve GO onayı bekleyen değerlendirme
        $cagri1 = FundingCall::create(['title' => '[DEMO] Dijital Üretim Destek Çağrısı', 'institution' => 'Demo Kurum', 'program' => 'Demo Program', 'deadline' => $this->gun(5), 'status' => 'Açık']);
        FundingCall::create(['title' => '[DEMO] Yeşil Dönüşüm Hibe Çağrısı', 'institution' => 'Demo Kurum', 'program' => 'Demo Program', 'deadline' => $this->gun(14), 'status' => 'Açık']);
        FundingCall::create(['title' => '[DEMO] Eğitim ve Kapasite Çağrısı', 'institution' => 'Demo Kurum', 'program' => 'Demo Program', 'deadline' => $this->gun(27), 'status' => 'Açık']);

        $degerlendirme = Evaluation::create([
            'funding_call_id' => $cagri1->id, 'project_title' => '[DEMO] Dijital Üretim Fikri',
            'evaluator' => 'Demo Komite', 'score' => 78, 'decision' => 'GO', 'approval_status' => 'Onay Bekliyor',
        ]);
        $this->gerilet('evaluations', $degerlendirme->id, 2);
    }

    private function temizle(): void
    {
        $projeler = Project::where('title', 'like', '[DEMO]%')->pluck('id');

        Task::whereIn('project_id', $projeler)->delete();
        Risk::whereIn('project_id', $projeler)->delete();
        ProjectGate::whereIn('project_id', $projeler)->delete();
        Project::whereIn('id', $projeler)->delete();
        Evaluation::where('project_title', 'like', '[DEMO]%')->delete();
        FundingCall::where('title', 'like', '[DEMO]%')->delete();
    }
}