<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\ExternalCall;
use App\Models\FundingCall;
use App\Models\KnowledgeBase;
use App\Models\Project;
use App\Models\ProjectGate;
use App\Models\ProjectPartner;
use App\Models\BudgetPayment;
use App\Models\Risk;
use App\Models\Task;
use App\Support\Gates;
use App\Support\ProjectFolders;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * İş akışı dökümanı, bölüm 17: Raporlama üç seviyede
 *  A. Teknik (faaliyetler, çıktılar, göstergeler, sonuçlar)
 *  B. Finansal (harcamalar, bütçe gerçekleşmesi, partner payları)
 *  C. Yönetim (ilerleme, riskler, gecikmeler, sapmalar, partner sorunları, karar bekleyenler)
 * Raporlar yazdırılabilir sayfalardır (PDF olarak kaydedilebilir); teknik ve finansal rapor Excel (CSV) olarak da indirilir.
 */
class ReportController extends Controller
{
    private const YURUYEN = ['Kabul', 'Sözleşme', 'Uygulama'];

    public function index(Request $request)
    {
        $asama = $request->query('asama');

        $projeler = Project::query()
            ->when($asama, fn ($q) => $q->where('stage', $asama))
            ->orderByDesc('id')
            ->get();

        return view('admin.reports.index', compact('projeler', 'asama'));
    }

    // ---------------------------------------------------------------- C. Yönetim raporu
    public function management()
    {
        $bugun = Carbon::today();
        $projeler = Project::with('tasks')->get();

        $asamalar = $projeler->groupBy('stage')->map(fn ($g) => $g->count());

        $yuruyen = $projeler->whereIn('stage', self::YURUYEN)->values();
        $ilerleme = $yuruyen->map(function ($p) {
            $g = $p->tasks;

            return [
                'proje'    => $p,
                'faaliyet' => $g->count(),
                'tamam'    => $g->where('status', 'Tamamlandı')->count(),
                'ilerleme' => $g->count() ? (int) round($g->avg('progress')) : null,
                'geciken'  => $g->filter(fn ($t) => $t->isOverdue())->count(),
                'planli'   => (float) $g->sum('planned_budget'),
                'harcanan' => (float) $g->sum('actual_spent'),
            ];
        });

        $tumGorevler = $yuruyen->flatMap(fn ($p) => $p->tasks);
        $genelIlerleme = $tumGorevler->count() ? (int) round($tumGorevler->avg('progress')) : null;

        $riskler = Risk::with('project')
            ->where('kind', 'Risk')
            ->where('status', '!=', 'Kapandı')
            ->where('score', '>=', 10)
            ->orderByDesc('score')
            ->get();

        $gecikenler = Task::with('project')
            ->whereNotNull('due_date')
            ->where('status', '!=', 'Tamamlandı')
            ->whereDate('due_date', '<', $bugun->toDateString())
            ->orderBy('due_date')
            ->get();

        $sapmalar = [];
        foreach ($projeler as $p) {
            $planli = (float) $p->tasks->sum('planned_budget');
            $harcanan = (float) $p->tasks->sum('actual_spent');
            $butce = (float) $p->budget;

            if ($butce > 0 && $planli > $butce) {
                $sapmalar[] = ['proje' => $p, 'tur' => 'Faaliyet bütçeleri toplamı proje bütçesini aşıyor', 'a' => $planli, 'b' => $butce];
            }
            if ($planli > 0 && $harcanan > $planli) {
                $sapmalar[] = ['proje' => $p, 'tur' => 'Harcama, planlanan faaliyet bütçesini aşıyor', 'a' => $harcanan, 'b' => $planli];
            }
        }

        $partnerSorunlari = ProjectPartner::with(['project', 'partner'])
            ->whereIn('project_id', $yuruyen->pluck('id'))
            ->where(function ($q) {
                $q->where('status', 'Ayrıldı')->orWhereIn('documents_status', ['Eksik', 'Kısmen']);
            })
            ->get();

        $kararlar = collect();
        foreach (Evaluation::where('approval_status', 'Onay Bekliyor')->get() as $e) {
            $kararlar->push(['tur' => 'Ön değerlendirme onayı', 'konu' => $e->project_title]);
        }
        foreach ($projeler->where('design_status', 'Onay Bekliyor') as $p) {
            $kararlar->push(['tur' => 'Proje tasarımı onayı (Gate 2)', 'konu' => $p->title]);
        }
        foreach (ProjectGate::with('project')->where('status', 'Onay Bekliyor')->get() as $g) {
            $kararlar->push([
                'tur'  => 'Karar kapısı onayı: ' . (Gates::TANIM[$g->gate]['baslik'] ?? $g->gate),
                'konu' => optional($g->project)->title,
            ]);
        }
        foreach (Evaluation::where('decision', 'GO')->where('approval_status', 'Onaylandı')->doesntHave('project')->get() as $e) {
            $kararlar->push(['tur' => 'GO onaylandı, proje henüz açılmadı', 'konu' => $e->project_title]);
        }

        $son = $bugun->copy()->addDays(30)->toDateString();
        $yaklasanRadar = ExternalCall::whereNotNull('deadline')
            ->whereDate('deadline', '>=', $bugun->toDateString())
            ->whereDate('deadline', '<=', $son)
            ->orderBy('deadline')
            ->take(15)
            ->get();
        $yaklasanFon = FundingCall::whereNotNull('deadline')
            ->whereDate('deadline', '>=', $bugun->toDateString())
            ->whereDate('deadline', '<=', $son)
            ->orderBy('deadline')
            ->take(10)
            ->get();
        $sozlesmeler = \App\Models\ProjectContract::with('project')
            ->whereIn('status', ['İmzalandı', 'Yürürlükte'])
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<=', $son)
            ->orderBy('end_date')
            ->take(15)
            ->get();
        $hizmetler = \App\Models\ProjectMemory::with('project')
            ->whereIn('service_status', ['Planlandı', 'Başladı', 'Sürekli hizmet'])
            ->orderBy('service_status')
            ->take(20)
            ->get();
        return view('admin.reports.management', compact(
            'asamalar', 'ilerleme', 'genelIlerleme', 'riskler', 'gecikenler', 'sapmalar',
              'partnerSorunlari', 'kararlar', 'yaklasanRadar', 'yaklasanFon', 'sozlesmeler', 'hizmetler'
        ));
    }

    // ---------------------------------------------------------------- A. Teknik rapor
    public function technical(Request $request, Project $project)
    {
        $tasks = Task::where('project_id', $project->id)->orderBy('due_date')->orderBy('id')->get();

        if ($request->query('indir') === 'excel') {
            $satirlar = $tasks->map(fn ($t) => [
                $t->title,
                $t->assigned_to,
                $this->tarih($t->start_date),
                $this->tarih($t->due_date),
                $t->status,
                $t->progress,
                $t->deliverable,
                $t->deliverable_status,
                $t->indicator,
                $t->indicator_target,
                $t->indicator_actual,
                $t->indicator_percent,
            ])->all();

            return $this->csv(
                'teknik-rapor-' . Str::slug($project->title) . '-' . now()->format('Ymd') . '.csv',
                ['Faaliyet', 'Sorumlu', 'Başlangıç', 'Bitiş', 'Durum', 'İlerleme %', 'Çıktı', 'Çıktı durumu',
                 'Gösterge', 'Hedef', 'Gerçekleşen', 'Gerçekleşme %'],
                $satirlar
            );
        }

        $ciktilar = $tasks->filter(fn ($t) => trim((string) $t->deliverable) !== '')->values();
        $gostergeler = $tasks->filter(fn ($t) => trim((string) $t->indicator) !== '' || (float) $t->indicator_target > 0)->values();
        $gates = ProjectGate::where('project_id', $project->id)->get()->keyBy('gate');
        $belgeSayilari = KnowledgeBase::where('project_id', $project->id)
            ->selectRaw('folder, count(*) as adet')
            ->groupBy('folder')
            ->pluck('adet', 'folder');

        $ilerleme = $tasks->count() ? (int) round($tasks->avg('progress')) : null;
        $yuzdeli = $gostergeler->filter(fn ($t) => $t->indicator_percent !== null);
        $gostergeOrt = $yuzdeli->count() ? (int) round($yuzdeli->avg(fn ($t) => min(100, $t->indicator_percent))) : null;
        $klasorler = ProjectFolders::KLASORLER;

        return view('admin.reports.technical', compact(
            'project', 'tasks', 'ciktilar', 'gostergeler', 'gates', 'belgeSayilari', 'ilerleme', 'gostergeOrt', 'klasorler'
        ));
    }

    // ---------------------------------------------------------------- B. Finansal rapor
    public function financial(Request $request, Project $project)
    {
        $tasks = Task::where('project_id', $project->id)->orderBy('due_date')->orderBy('id')->get();
        $planli = (float) $tasks->sum('planned_budget');
        $harcanan = (float) $tasks->sum('actual_spent');

        if ($request->query('indir') === 'excel') {
            $satirlar = $tasks->map(function ($t) {
                $p = (float) $t->planned_budget;
                $h = (float) $t->actual_spent;

                return [$t->title, $t->status, $p, $h, $h - $p, $p > 0 ? round($h / $p * 100) : ''];
            })->all();
            $satirlar[] = ['TOPLAM', '', $planli, $harcanan, $harcanan - $planli, $planli > 0 ? round($harcanan / $planli * 100) : ''];

            return $this->csv(
                'finansal-rapor-' . Str::slug($project->title) . '-' . now()->format('Ymd') . '.csv',
                ['Faaliyet', 'Durum', 'Planlanan', 'Harcanan', 'Sapma', 'Gerçekleşme %'],
                $satirlar
            );
        }

            $partnerler = ProjectPartner::with('partner')->where('project_id', $project->id)->get();
        $odemeler = BudgetPayment::with('item.projectPartner.partner')
            ->where('project_id', $project->id)
            ->orderBy('invoice_date')->orderBy('id')->get();

        return view('admin.reports.financial', compact('project', 'tasks', 'planli', 'harcanan', 'partnerler', 'odemeler'));
    }

    // ---------------------------------------------------------------- yardımcılar
    private function tarih($deger): string
    {
        return $deger ? Carbon::parse($deger)->format('d.m.Y') : '';
    }

    // Excel'in doğrudan açabildiği CSV (UTF-8 + noktalı virgül)
    private function csv(string $dosyaAdi, array $baslik, array $satirlar)
    {
        return response()->streamDownload(function () use ($baslik, $satirlar) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $baslik, ';', '"', '\\');
            foreach ($satirlar as $satir) {
                fputcsv($out, $satir, ';', '"', '\\');
            }
            fclose($out);
        }, $dosyaAdi, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}