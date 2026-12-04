<?php

namespace Database\Seeders;

use App\Models\FundingCall;
use App\Models\Project;
use App\Models\ProjectContract;
use App\Models\ProjectMemory;
use App\Models\Risk;
use App\Models\Task;
use Illuminate\Database\Seeder;

/**
 * Sunum için örnek veri.
 * Çalıştırma: php artisan db:seed --class=SunumVerisiSeeder
 */
class SunumVerisiSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('Canlı ortamda örnek veri eklenmez.');

            return;
        }

        $gun = fn (int $n) => now()->addDays($n)->toDateString();

        // ---- Projeler
        $p1 = Project::firstOrCreate(['title' => 'Dijital Dönüşüm Destek Programı'], [
            'manager' => 'Ayşe Demir', 'responsible' => 'Mehmet Kaya', 'unit' => 'Proje Departmanı',
            'program' => 'Zafer Kalkınma Ajansı - Mali Destek', 'budget' => 850000, 'currency' => 'TRY',
            'stage' => 'Uygulama', 'role' => 'Proje Sahibi',
            'next_action' => 'Ara rapor taslağı hazırlanacak', 'next_report_date' => $gun(5),
        ]);

        $p2 = Project::firstOrCreate(['title' => 'Yeşil Dönüşüm ve Sıfır Atık İşbirliği'], [
            'manager' => 'Ayşe Demir', 'responsible' => 'Elif Yıldız', 'unit' => 'Dış İlişkiler Birimi',
            'program' => 'LIFE', 'budget' => 1200000, 'currency' => 'EUR',
            'stage' => 'Uygulama', 'role' => 'Ortak',
            'next_action' => 'Pilot firmalarla toplantı', 'next_report_date' => $gun(20),
        ]);

        $p3 = Project::firstOrCreate(['title' => 'Uşak İhracat Ağı'], [
            'manager' => 'Can Aksoy', 'responsible' => 'Mehmet Kaya', 'unit' => 'Dış Ticaret Birimi',
            'program' => 'Ticaret Bakanlığı', 'budget' => 400000, 'currency' => 'TRY',
            'stage' => 'Hazırlanıyor', 'role' => 'Proje Sahibi',
            'next_action' => 'Başvuru formunun tamamlanması',
        ]);

        $p4 = Project::firstOrCreate(['title' => 'KOBİ Eğitim ve Danışmanlık Programı (2025)'], [
            'manager' => 'Ayşe Demir', 'responsible' => 'Elif Yıldız', 'unit' => 'Proje Departmanı',
            'program' => 'KOSGEB', 'budget' => 300000, 'currency' => 'TRY',
            'stage' => 'Tamamlandı', 'role' => 'Proje Sahibi',
        ]);

        // ---- Faaliyetler
        $gorevler = [
            [$p1, 'Eğitim materyallerinin hazırlanması', 'Mehmet Kaya', 'Devam Ediyor', -4, false, 'Eğitim seti', 'Hazırlanıyor', 'Hazırlanan eğitim modülü', 5, 2],
            [$p1, 'Firma ziyaretleri', 'Elif Yıldız', 'Tamamlandı', -20, true, 'Ziyaret raporu', 'Teslim edildi', 'Ziyaret edilen firma', 20, 20],
            [$p1, 'İkinci dönem eğitimleri', 'Mehmet Kaya', 'Yapılacak', 6, false, null, null, null, 0, 0],
            [$p2, 'Atık analizi çalıştayı', 'Elif Yıldız', 'Tamamlandı', -15, true, 'Çalıştay raporu', 'Onaylandı', 'Katılan firma', 15, 17],
            [$p2, 'Pilot uygulama', 'Elif Yıldız', 'Devam Ediyor', 25, false, 'Pilot sonuç raporu', 'Hazırlanıyor', 'Pilot firma', 8, 3],
            [$p3, 'Başvuru formunun yazılması', 'Mehmet Kaya', 'Devam Ediyor', 3, false, null, null, null, 0, 0],
        ];

        foreach ($gorevler as [$proje, $baslik, $sorumlu, $durum, $fark, $kanit, $cikti, $ciktiDurumu, $gosterge, $hedef, $gerceklesen]) {
            Task::firstOrCreate(['project_id' => $proje->id, 'title' => $baslik], [
                'assigned_to'        => $sorumlu,
                'status'             => $durum,
                'start_date'         => $gun($fark - 30),
                'due_date'           => $gun($fark),
                'progress'           => $durum === 'Tamamlandı' ? 100 : ($durum === 'Devam Ediyor' ? 50 : 0),
                'evidence_collected' => $kanit,
                'deliverable'        => $cikti,
                'deliverable_status' => $ciktiDurumu ?? 'Bekliyor',
                'indicator'          => $gosterge,
                'indicator_target'   => $hedef,
                'indicator_actual'   => $gerceklesen,
            ]);
        }

        // ---- Riskler
        Risk::firstOrCreate(['project_id' => $p1->id, 'title' => 'Katılımcı sayısının hedefin altında kalması'], [
            'kind' => 'Risk', 'probability' => 4, 'impact' => 5, 'score' => 20, 'status' => 'Açık',
            'responsible' => 'Mehmet Kaya', 'preventive_action' => 'Ek duyuru ve firmalara birebir davet',
        ]);
        Risk::firstOrCreate(['project_id' => $p2->id, 'title' => 'Pilot firmaların takvim değişikliği'], [
            'kind' => 'Risk', 'probability' => 2, 'impact' => 3, 'score' => 6, 'status' => 'İzleniyor',
            'responsible' => 'Elif Yıldız', 'preventive_action' => 'Yedek firma listesi',
        ]);

        // ---- Sözleşmeler
        ProjectContract::firstOrCreate(['project_id' => $p1->id, 'kind' => 'Hibe Sözleşmesi', 'reference_no' => 'ZKA-2025-001'], [
            'signed_date' => $gun(-300), 'start_date' => $gun(-290), 'end_date' => $gun(12),
            'amount' => 850000, 'status' => 'Yürürlükte',
        ]);
        ProjectContract::firstOrCreate(['project_id' => $p2->id, 'kind' => 'Hibe Sözleşmesi', 'reference_no' => 'LIFE-2026-014'], [
            'signed_date' => $gun(-120), 'start_date' => $gun(-110), 'end_date' => $gun(300),
            'amount' => 1200000, 'status' => 'Yürürlükte',
        ]);

        // ---- Tamamlanan proje için Hafıza Kartı
        ProjectMemory::firstOrCreate(['project_id' => $p4->id], [
            'achievements'       => '120 firmaya eğitim verildi, 35 firma danışmanlık aldı.',
            'problems'           => 'Eğitim saatleri üretim yoğunluğuna denk geldi.',
            'lessons'            => 'Eğitimler sabah erken saatlerde ve sektör bazlı gruplarla yapıldığında katılım arttı.',
            'experts'            => 'KOSGEB uzmanı, üniversiteden iki öğretim üyesi',
            'training_materials' => 'Dijitalleşme el kitabı, ihracat rehberi',
            'new_ideas'          => 'Sektörel ihracat kulüpleri kurulabilir.',
            'sample_documents'   => 'Katılım formu, memnuniyet anketi',
            'service_status'     => 'Sürekli hizmet',
            'service_name'       => 'KOBİ Danışmanlık Masası',
            'service_start'      => '2025-09-01',
        ]);

        // ---- Fon havuzu: 1 / 7 / 30 gün kala örnekleri
        $cagrilar = [
            ['KOSGEB Dijital Dönüşüm Desteği', 'KOSGEB', 1, 'Açık'],
            ['Zafer Kalkınma Ajansı Mali Destek Programı', 'Zafer Kalkınma Ajansı', 6, 'Açık'],
            ['Ticaret Bakanlığı E-İhracat Desteği', 'Ticaret Bakanlığı', 28, 'Açık'],
        ];

        foreach ($cagrilar as [$baslik, $kurum, $fark, $durum]) {
            FundingCall::firstOrCreate(['title' => $baslik], [
                'institution' => $kurum,
                'start_date'  => $gun($fark - 45),
                'deadline'    => $gun($fark),
                'status'      => $durum,
                'description' => 'Sunum için örnek kayıt.',
            ]);
        }

        $this->command?->info('Sunum verisi eklendi.');
    }
}