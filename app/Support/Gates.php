<?php

namespace App\Support;

use App\Http\Controllers\Admin\ProjectDesignController;
use App\Models\Project;
use App\Models\ProjectGate;
use App\Models\ProjectPartner;
use App\Models\Risk;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * İş akışı belgesindeki karar kapıları (Kapı 3, 4, 6, 7) ve kontrol listeleri.
 */
class Gates
{
    public const TANIM = [
        'kalite' => [
            'no'       => 3,
            'baslik'   => 'Başvuru Öncesi Kalite Kapısı',
            'soru'     => 'Proje başvuruya hazır mı?',
            'onay'     => 'Başvuruya Hazır',
            'tip'      => 'liste',
            'maddeler' => [
                'k1'  => 'Başvuru rehberine uygunluk',
                'k2'  => 'Uygun başvuru sahibi kontrolü',
                'k3'  => 'Tüm bölümlerin tamamlanması',
                'k4'  => 'Problem–amaç uyumu',
                'k5'  => 'Amaç–faaliyet uyumu',
                'k6'  => 'Faaliyet–bütçe uyumu',
                'k7'  => 'Gösterge–sonuç uyumu',
                'k8'  => 'Ortak rollerinin açıklığı',
                'k9'  => 'Bütçe doğruluğu',
                'k10' => 'Risklerin tanımlanması',
                'k11' => 'Sürdürülebilirlik yaklaşımı',
                'k12' => 'Görünürlük planı',
                'k13' => 'Uşak/üye katkısının açıklığı',
                'k14' => 'Zorunlu ekler',
                'k15' => 'Yetkili imzalar',
                'k16' => 'Son başvuru tarihi ve saat kontrolü',
            ],
        ],
        'kickoff' => [
            'no'       => 4,
            'baslik'   => 'Proje Başlangıç (Kick-off) Onayı',
            'soru'     => 'Kabul edilen proje uygulamaya hazır mı?',
            'onay'     => 'Başlangıç Onaylandı',
            'tip'      => 'liste',
            'maddeler' => [
                'ko1'  => 'Hibe/sözleşme analizi',
                'ko2'  => 'Proje başlangıç toplantısı',
                'ko3'  => 'Proje organizasyon yapısının oluşturulması',
                'ko4'  => 'Proje sorumlusunun atanması',
                'ko5'  => 'İş paketlerinin açılması',
                'ko6'  => 'Faaliyet takviminin oluşturulması',
                'ko7'  => 'Görev dağılımının yapılması',
                'ko8'  => 'Partner görevlerinin netleştirilmesi',
                'ko9'  => 'Proje bütçesinin açılması',
                'ko10' => 'Satın alma planının hazırlanması',
                'ko11' => 'Risk matrisinin oluşturulması',
                'ko12' => 'İletişim ve görünürlük planının hazırlanması',
                'ko13' => 'Raporlama takviminin oluşturulması',
                'ko14' => 'Belge ve arşiv sisteminin kurulması',
            ],
        ],
        'kapanis' => [
            'no'       => 6,
            'baslik'   => 'Proje Kapanış Onayı',
            'soru'     => 'Tüm teknik, mali ve idari yükümlülükler tamamlandı mı?',
            'onay'     => 'Kapanış Onaylandı',
            'tip'      => 'liste',
            'maddeler' => [
                'kp1'  => 'Tüm faaliyetler tamamlandı',
                'kp2'  => 'Tüm çıktılar teslim edildi',
                'kp3'  => 'Göstergeler kontrol edildi',
                'kp4'  => 'Son teknik rapor tamamlandı',
                'kp5'  => 'Finansal rapor tamamlandı',
                'kp6'  => 'Partner belgeleri tamamlandı',
                'kp7'  => 'Satın alma dosyaları tamamlandı',
                'kp8'  => 'Görünürlük yükümlülükleri tamamlandı',
                'kp9'  => 'Denetim dosyası hazırlandı',
                'kp10' => 'Proje dokümanları arşivlendi',
                'kp11' => 'Sürdürülebilirlik planı oluşturuldu',
                'kp12' => 'Öğrenilen dersler kaydedildi',
            ],
        ],
        'kurumsal' => [
            'no'       => 7,
            'baslik'   => 'Sürdürülebilirlik ve Kurumsallaştırma',
            'soru'     => 'Proje sonuçlarından hangileri TSO’nun sürekli hizmetlerine dönüştürülecek?',
            'onay'     => 'Kurumsallaştırma Onaylandı',
            'tip'      => 'metin',
            'maddeler' => [
                'q1' => 'Hangi hizmetler devam edecek?',
                'q2' => 'Hangi eğitim içerikleri tekrar kullanılabilir?',
                'q3' => 'Hangi metodolojiler kurumsallaştırılabilir?',
                'q4' => 'Hangi yeni üye hizmetleri oluşturulabilir?',
                'q5' => 'Hangi uzmanlık TSO bünyesinde kalmıştır?',
                'q6' => 'Hangi paydaş ilişkileri devam ettirilebilir?',
                'q7' => 'Hangi proje çıktıları yeni projelerde kullanılabilir?',
                'q8' => 'Öğrenilen dersler ve karşılaşılan sorunlar',
                'q9' => 'Yeni proje ve yeni hizmet fikirleri',
            ],
        ],
    ];

    // Kapının açılabilmesi için gereken önkoşul. Sağlanıyorsa null döner.
    public static function onKosul(Project $p, string $gate): ?string
    {
        switch ($gate) {
            case 'kalite':
                return $p->design_status === 'Onaylandı' ? null : 'Önce Kapı 2 (Proje Tasarım Onayı) alınmalı.';
            case 'kickoff':
                return in_array($p->stage, ['Kabul', 'Sözleşme', 'Uygulama'], true)
                    ? null : 'Proje durumu Kabul, Sözleşme veya Uygulama olmalı.';
            case 'kapanis':
                return in_array($p->stage, ['Uygulama', 'Tamamlandı'], true)
                    ? null : 'Proje durumu Uygulama veya Tamamlandı olmalı.';
            case 'kurumsal':
                $kapanis = ProjectGate::where('project_id', $p->id)
                    ->where('gate', 'kapanis')->where('status', 'Onaylandı')->exists();

                return $kapanis ? null : 'Önce Kapı 6 (Proje Kapanış Onayı) alınmalı.';
        }

        return null;
    }
    // Kapı 6 için: projede açık kalan yükümlülükleri listeler (engellemez, uyarır).
    public static function kapanisUyarilari(Project $p): array
    {
        $u = [];

        $acik = $p->tasks()->where('status', '!=', 'Tamamlandı')->count();
        if ($acik > 0) {
            $u[] = $acik . ' faaliyet henüz tamamlanmadı.';
        }

        $teslimsiz = $p->tasks()
            ->whereNotNull('deliverable')->where('deliverable', '!=', '')
            ->whereNotIn('deliverable_status', ['Teslim edildi', 'Onaylandı'])
            ->count();
        if ($teslimsiz > 0) {
            $u[] = $teslimsiz . ' çıktı teslim edilmemiş veya onaylanmamış.';
        }

        $geride = $p->tasks()->where('indicator_target', '>', 0)->get()
            ->filter(fn ($g) => (float) $g->indicator_actual < (float) $g->indicator_target)
            ->count();
        if ($geride > 0) {
            $u[] = $geride . ' göstergede hedefe ulaşılmamış.';
        }

        $acikRisk = Risk::where('project_id', $p->id)->where('status', '!=', 'Kapandı')->count();
        if ($acikRisk > 0) {
            $u[] = $acikRisk . ' risk veya sorun kaydı hâlâ açık.';
        }

        $bekleyen = \App\Models\BudgetPayment::where('project_id', $p->id)->where('status', 'Bekliyor')->count();
        if ($bekleyen > 0) {
            $u[] = $bekleyen . ' ödeme kaydı "Bekliyor" durumunda.';
        }

        $satinAlma = \App\Models\Procurement::where('project_id', $p->id)
            ->whereNotIn('status', ['Teslim edildi', 'Ödendi', 'İptal'])
            ->count();
        if ($satinAlma > 0) {
            $u[] = $satinAlma . ' satın alma henüz kapanmamış.';
        }

        $belgesiz = ProjectPartner::where('project_id', $p->id)
            ->where('status', '!=', 'Ayrıldı')
            ->where(function ($q) {
                $q->whereNull('documents_status')->orWhere('documents_status', '!=', 'Tamam');
            })->count();
        if ($belgesiz > 0) {
            $u[] = $belgesiz . ' ortağın belgeleri tamamlanmamış.';
        }
        $hafiza = \App\Models\ProjectMemory::where('project_id', $p->id)->first();
        if (! $hafiza || blank(trim((string) $hafiza->lessons))) {
            $u[] = 'Proje Hafıza Kartı\'nda öğrenilen dersler yazılmamış.';
        }
                $sozlesme = \App\Models\ProjectContract::where('project_id', $p->id)->get();
        if ($sozlesme->isEmpty()) {
            $u[] = 'Sözleşme Takibi sayfasında kayıtlı sözleşme yok.';
        } else {
            $kapanmamis = $sozlesme->whereIn('status', ['İmzalandı', 'Yürürlükte'])->count();
            if ($kapanmamis > 0) {
                $u[] = $kapanmamis . ' sözleşme kaydı "Tamamlandı" olarak işaretlenmemiş.';
            }
        }
        return $u;
    }
    // Maddelerin yanında gösterilen sistem ipuçları. Karar yine insanındır.
    public static function ipuclari(Project $p, string $gate): array
    {
        $gorevler = $p->tasks()->get();
        $toplam = $gorevler->count();
        $ortaklar = ProjectPartner::where('project_id', $p->id)->get();
        $cagri = $p->fundingCall;
        $dolu = fn ($alan) => filled(trim((string) $p->{$alan}));
        $say = fn ($n) => number_format((float) $n, 0, ',', '.');
        $alanDurumu = fn ($alan, $ad) => $ad . ($dolu($alan) ? ' alanı dolu.' : ' alanı boş.');
        $riskSayisi = Risk::where('project_id', $p->id)->where('kind', 'Risk')->count();
        $kalemler = \App\Models\BudgetItem::where('project_id', $p->id)->get();
        $odenen = (float) \App\Models\BudgetPayment::where('project_id', $p->id)->where('status', 'Ödendi')->sum('amount');
        $odemeliKalem = \App\Models\BudgetPayment::where('project_id', $p->id)->pluck('budget_item_id')->unique()->count();
        $belgeler = \App\Models\KnowledgeBase::where('project_id', $p->id)->get();
        $klasorde = fn ($kod) => $belgeler->where('folder', $kod)->count();
        $doluKlasor = $belgeler->pluck('folder')->filter()->unique()->count();
        if ($gate === 'kalite') {
            $tasarimDolu = collect(array_keys(ProjectDesignController::ZORUNLU))->filter(fn ($a) => $dolu($a))->count();
            $faaliyetButce = (float) $gorevler->sum('planned_budget');
            $butcesiz = $gorevler->filter(fn ($g) => (float) $g->planned_budget <= 0)->count();
            $rolsuz = $ortaklar->filter(fn ($o) => blank($o->work_packages))->count();

            if ($cagri && $cagri->deadline) {
                $gun = (int) now()->startOfDay()->diffInDays(Carbon::parse($cagri->deadline)->startOfDay(), false);
                $sonTarih = Carbon::parse($cagri->deadline)->format('d.m.Y')
                    . ($gun >= 0 ? " ($gun gün kaldı)" : ' (süresi geçmiş)');
            } else {
                $sonTarih = 'Bağlı çağrıda son başvuru tarihi yok.';
            }

            return [
                'k1'  => $cagri ? 'Bağlı çağrı: ' . $cagri->title . ' (' . ($cagri->institution ?: '-') . ')' : 'Projeye bağlı çağrı kaydı yok.',
                'k2'  => $cagri && $cagri->eligible_applicants ? 'Çağrıdaki şart: ' . Str::limit($cagri->eligible_applicants, 160) : 'Çağrıda uygun başvuru sahibi bilgisi girilmemiş.',
                'k3'  => 'Tasarım alanlarından ' . $tasarimDolu . '/9 tanesi dolu.',
                'k5'  => $toplam . ' faaliyet tanımlı.',
                'k6'  => 'Faaliyet bütçeleri toplamı: ' . $say($faaliyetButce) . ' / Proje bütçesi: ' . $say($p->budget),
                'k7'  => $alanDurumu('indicators', 'Göstergeler'),
                'k8'  => $ortaklar->count() . ' ortak bağlı; rolü veya iş paketi yazılmamış ortak: ' . $rolsuz,
                                'k9'  => 'Bütçe kalemleri toplamı: ' . $say($kalemler->sum('total_cost')) . ' / Proje bütçesi: ' . $say($p->budget)
                    . '; uygun olmayan kalem: ' . $kalemler->where('eligible', false)->count()
                    . '; çifte finansman notlu kalem: ' . $kalemler->filter(fn ($i) => filled($i->other_funding))->count()
                    . '; bütçesi girilmemiş faaliyet: ' . $butcesiz,
                'k14' => 'Proje dosyasında ' . $belgeler->count() . ' belge var; dolu klasör: ' . $doluKlasor . '/15 (01 Başvuru: ' . $klasorde('01') . ' belge).',
                'k10' => $riskSayisi . ' risk kaydı var.',
                'k11' => $alanDurumu('sustainability_plan', 'Sürdürülebilirlik'),
                'k12' => $alanDurumu('visibility_plan', 'Görünürlük'),
                'k13' => $cagri && $cagri->member_benefit ? 'Çağrı kartı: ' . Str::limit($cagri->member_benefit, 160) : 'Çağrı kartında üye faydası girilmemiş.',
                'k16' => 'Son başvuru: ' . $sonTarih,
            ];
        }

        if ($gate === 'kickoff') {
            $tarihli = $gorevler->filter(fn ($g) => $g->start_date && $g->due_date)->count();
            $atanmis = $gorevler->filter(fn ($g) => filled($g->assigned_to))->count();

            return [
                'ko1'  => $p->contract_date ? 'Sözleşme tarihi: ' . Carbon::parse($p->contract_date)->format('d.m.Y') : 'Sözleşme tarihi girilmemiş.',
                'ko4'  => 'Proje yöneticisi: ' . $p->manager,
                'ko6'  => 'Başlangıç ve bitiş tarihi olan faaliyet: ' . $tarihli . '/' . $toplam,
                'ko7'  => 'Sorumlusu atanmış faaliyet: ' . $atanmis . '/' . $toplam,
                'ko8'  => $ortaklar->count() . ' ortak; teyit edilen: ' . $ortaklar->where('status', 'Teyit edildi')->count(),
                    'ko9'  => 'Proje bütçesi: ' . $say($p->budget) . ' ' . $p->currency . '; ' . $kalemler->count() . ' bütçe kalemi tanımlı.',
                'ko14' => 'Proje dosyasında ' . $belgeler->count() . ' belge var; dolu klasör: ' . $doluKlasor . '/15.',
                'ko11' => $riskSayisi . ' risk kaydı var.',
                'ko12' => $alanDurumu('visibility_plan', 'Görünürlük planı'),
            ];
        }

        if ($gate === 'kapanis') {
            $tamam = $gorevler->where('status', 'Tamamlandı')->count();
            $ciktili = $gorevler->filter(fn ($g) => filled($g->deliverable));
            $teslim = $ciktili->filter(fn ($g) => in_array($g->deliverable_status, ['Teslim edildi', 'Onaylandı'], true))->count();
            $gostergeli = $gorevler->filter(fn ($g) => (float) $g->indicator_target > 0);
            $hedefte = $gostergeli->filter(fn ($g) => (float) $g->indicator_actual >= (float) $g->indicator_target)->count();
            $kurumsal = ProjectGate::where('project_id', $p->id)->where('gate', 'kurumsal')->first();
            $dersler = filled(trim((string) ($kurumsal?->items['q8']['not'] ?? '')));

            return [
                'kp1'  => 'Tamamlanan faaliyet: ' . $tamam . '/' . $toplam,
                'kp2'  => 'Çıktısı olan ' . $ciktili->count() . ' faaliyetten teslim edilen veya onaylanan: ' . $teslim,
                'kp3'  => 'Göstergesi olan ' . $gostergeli->count() . ' faaliyetten hedefe ulaşan: ' . $hedefte,
                'kp5'  => 'Ödenen toplam: ' . $say($odenen) . ' / bütçe kalemleri toplamı: ' . $say($kalemler->sum('total_cost')) . '; Raporlar klasöründe ' . $klasorde('13') . ' belge.',
                'kp7'  => 'Fatura veya ödeme kaydı girilmiş kalem: ' . $odemeliKalem . '/' . $kalemler->count() . '; Satın Alma klasöründe ' . $klasorde('06') . ' belge.',
                'kp8'  => 'Görünürlük klasöründe ' . $klasorde('11') . ' belge.',
                'kp9'  => 'Denetim klasöründe ' . $klasorde('14') . ' belge.',
                'kp10' => 'Proje dosyasında ' . $belgeler->count() . ' belge var; dolu klasör: ' . $doluKlasor . '/15.',
                'kp6'  => $ortaklar->count() . ' ortaktan belgeleri tamam olan: ' . $ortaklar->where('documents_status', 'Tamam')->count(),
                'kp11' => $alanDurumu('sustainability_plan', 'Sürdürülebilirlik planı'),
                'kp12' => $dersler ? 'Kapı 7 sayfasında öğrenilen dersler yazılmış.' : 'Kapı 7 sayfasında öğrenilen dersler henüz yazılmamış.',
            ];
        }

        return [];
    }
}