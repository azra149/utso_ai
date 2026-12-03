<?php

namespace App\Console\Commands;

use App\Models\FundingCall;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Console\Command;

class DemoSunum extends Command
{
    protected $signature = 'demo:sunum {--temizle : [SUNUM] kayıtlarını siler} {--force : Yerel ortam dışında da çalıştırır}';

    protected $description = 'UTSO sunumu için örnek proje, görev ve çağrı kayıtları oluşturur ([SUNUM] ön ekli)';

    public function handle(): int
    {
        if (! app()->environment('local') && ! $this->option('force')) {
            $this->error('Bu komut sadece yerel ortamda çalışır.');

            return self::FAILURE;
        }

        $ids = Project::where('title', 'like', '[SUNUM]%')->pluck('id');

        if ($this->option('temizle')) {
            Task::whereIn('project_id', $ids)->delete();
            Project::whereIn('id', $ids)->delete();
            FundingCall::where('title', 'like', '[SUNUM]%')->delete();
            $this->info('[SUNUM] kayıtları silindi.');

            return self::SUCCESS;
        }

        if ($ids->isNotEmpty()) {
            $this->warn('Sunum kayıtları zaten var. Silmek için: php artisan demo:sunum --temizle');

            return self::FAILURE;
        }

        $g = fn (int $n) => now()->addDays($n)->toDateString();

        // 1) Gecikmesi olan, uygulamadaki proje (özet ekranda kırmızı / GECİKTİ)
        $a = Project::create([
            'title' => '[SUNUM] Uşak Yeşil Dönüşüm Projesi', 'manager' => 'Proje Departmanı Yöneticisi',
            'responsible' => 'Ayşe Yılmaz', 'unit' => 'Proje Departmanı', 'program' => 'Horizon Europe',
            'budget' => 250000, 'currency' => 'EUR', 'stage' => 'Uygulama', 'role' => 'Proje Sahibi',
            'start_date' => $g(-90), 'end_date' => $g(270),
            'next_action' => 'Ortak toplantısı için tutanak hazırlanacak',
            'next_report_date' => $g(6), 'interim_report_date' => $g(6), 'final_report_date' => $g(270),
        ]);
        foreach ([
            ['Saha ziyaretleri', -4, 'Devam Ediyor', 40, false],
            ['Ortak kurum toplantısı', 3, 'Yapılacak', 0, false],
            ['Açılış etkinliği', -20, 'Tamamlandı', 100, true],
        ] as [$ad, $gun, $durum, $ilerleme, $kanit]) {
            Task::create([
                'project_id' => $a->id, 'title' => $ad, 'assigned_to' => 'Ayşe Yılmaz',
                'start_date' => $g($gun - 15), 'due_date' => $g($gun), 'status' => $durum,
                'progress' => $ilerleme, 'evidence_collected' => $kanit,
            ]);
        }

        // 2) Başvurusu yapılmış, sorunsuz proje (YOLUNDA)
        $b = Project::create([
            'title' => '[SUNUM] Dijital Dönüşüm Başvurusu', 'manager' => 'Proje Departmanı Yöneticisi',
            'responsible' => 'Mehmet Kaya', 'unit' => 'Dış Ticaret Birimi', 'program' => 'KOSGEB',
            'budget' => 500000, 'currency' => 'TRY', 'stage' => 'Başvuruldu', 'role' => 'Proje Sahibi',
            'next_action' => 'Değerlendirme sonucu beklenecek',
        ]);
        Task::create(['project_id' => $b->id, 'title' => 'Başvuru dosyası', 'assigned_to' => 'Mehmet Kaya',
            'due_date' => $g(40), 'status' => 'Devam Ediyor', 'progress' => 60, 'evidence_collected' => true]);

        // 3) Yaklaşan işi olan proje (DİKKAT)
        $c = Project::create([
            'title' => '[SUNUM] Mesleki Eğitim Kapasite Projesi', 'manager' => 'Proje Departmanı Yöneticisi',
            'responsible' => 'Zeynep Demir', 'unit' => 'Eğitim Birimi', 'program' => 'Erasmus+',
            'budget' => 120000, 'currency' => 'EUR', 'stage' => 'Hazırlanıyor', 'role' => 'Proje Ortağı',
            'next_action' => 'Ortak mektupları toplanacak',
        ]);
        Task::create(['project_id' => $c->id, 'title' => 'Ortak mektupları', 'assigned_to' => 'Zeynep Demir',
            'due_date' => $g(5), 'status' => 'Yapılacak', 'progress' => 0, 'evidence_collected' => false]);

        // 4) Tamamlanmış proje (Kapanış)
        Project::create([
            'title' => '[SUNUM] Tamamlanan Sektör Analizi Projesi', 'manager' => 'Proje Departmanı Yöneticisi',
            'responsible' => 'Ayşe Yılmaz', 'unit' => 'Proje Departmanı', 'program' => 'Zafer Kalkınma Ajansı',
            'budget' => 80000, 'currency' => 'TRY', 'stage' => 'Tamamlandı', 'role' => 'Proje Sahibi',
        ]);

        // Zaman bildirimi: 1 / 7 / 25 gün kala ve süresi geçmiş çağrı
        foreach ([[1, 'KRİTİK'], [7, 'UYARI'], [25, 'BİLGİ'], [-3, 'SÜRESİ DOLMUŞ']] as [$gun, $etiket]) {
            FundingCall::create([
                'title' => '[SUNUM] Örnek çağrı - ' . $etiket, 'institution' => 'KOSGEB', 'program' => 'Örnek Program',
                'start_date' => $g($gun - 60), 'deadline' => $g($gun), 'status' => 'Açık',
            ]);
        }

        $this->info('[SUNUM] kayıtları oluşturuldu: 4 proje, 5 görev, 4 çağrı.');
        $this->line('Silmek için: php artisan demo:sunum --temizle');

        return self::SUCCESS;
    }
}
