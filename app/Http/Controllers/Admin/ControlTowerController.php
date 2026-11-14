<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\ExternalCall;
use App\Models\FundingCall;
use App\Models\Project;
use App\Models\ProjectGate;
use App\Models\Risk;
use App\Models\Task;
use App\Support\Gates;
use Illuminate\Support\Carbon;

/**
 * Control Tower: Proje Departmanı için kural tabanlı uyarı ve takip paneli.
 */
class ControlTowerController extends Controller
{
    public function index()
    {
        $bugun = Carbon::today();

        // Bugünden kaç gün sonra? (+ gelecek, - geçmiş)
        $gun = fn ($tarih) => (int) $bugun->diffInDays(Carbon::parse($tarih)->startOfDay(), false);

        // 1) Faaliyetler: geciken ve 14 gün içinde bitecek olanlar
        $acik = Task::with('project')
            ->whereIn('status', ['Yapılacak', 'Devam Ediyor'])
            ->whereNotNull('due_date')
            ->orderBy('due_date')
            ->get();

        $faaliyetler = $acik
            ->map(fn ($t) => [
                'id'       => $t->id,
                'baslik'   => $t->title,
                'proje'    => $t->project?->title,
                'sorumlu'  => $t->assigned_to,
                'bitis'    => Carbon::parse($t->due_date)->format('d.m.Y'),
                'kalan'    => $gun($t->due_date),
                'durum'    => $t->status,
            ])
            ->filter(fn ($x) => $x['kalan'] <= 14)
            ->values();

        $gecikenSayisi = $faaliyetler->where('kalan', '<', 0)->count();
        $yaklasanSayisi = $faaliyetler->where('kalan', '>=', 0)->count();

        // 2) Yönetim kararı bekleyenler
        $kararlar = collect();

        foreach (Evaluation::where('approval_status', 'Onay Bekliyor')->get() as $e) {
            $kararlar->push([
                'tur'   => 'Kapı 1: GO/NO-GO onayı',
                'ad'    => $e->project_title,
                'link'  => route('admin.evaluations.edit', $e->id),
                'tarih' => $e->updated_at,
            ]);
        }

        foreach (Project::where('design_status', 'Onay Bekliyor')->get() as $p) {
            $kararlar->push([
                'tur'   => 'Kapı 2: Proje tasarım onayı',
                'ad'    => $p->title,
                'link'  => route('admin.projects.design', $p->id),
                'tarih' => $p->updated_at,
            ]);
        }

        foreach (ProjectGate::with('project')->where('status', 'Onay Bekliyor')->get() as $g) {
            $t = Gates::TANIM[$g->gate] ?? null;
            if (! $t || ! $g->project) {
                continue;
            }
            $kararlar->push([
                'tur'   => 'Kapı ' . $t['no'] . ': ' . $t['baslik'],
                'ad'    => $g->project->title,
                'link'  => route('admin.projects.gate', [$g->project_id, $g->gate]),
                'tarih' => $g->updated_at,
            ]);
        }

        $kararlar = $kararlar->sortBy('tarih')->values()->map(function ($k) {
            $k['bekleme'] = (int) $k['tarih']->diffInDays(now());

            return $k;
        });

        // 3) Bütçe durumu (kabul edilmiş / uygulamadaki projeler)
        $butceler = Project::whereIn('stage', ['Kabul', 'Sözleşme', 'Uygulama'])
            ->withSum('tasks as planlanan', 'planned_budget')
            ->withSum('tasks as harcanan', 'actual_spent')
            ->orderBy('title')
            ->get()
            ->map(function ($p) {
                $butce = (float) $p->budget;
                $plan = (float) $p->planlanan;
                $harca = (float) $p->harcanan;
                $oran = $butce > 0 ? (int) round($harca / $butce * 100) : null;

                $uyari = null;
                if ($butce > 0 && $harca > $butce) {
                    $uyari = ['Bütçe aşıldı', 'red'];
                } elseif ($butce > 0 && $plan > $butce) {
                    $uyari = ['Plan bütçeyi aşıyor', 'orange'];
                } elseif ($oran !== null && $oran >= 80) {
                    $uyari = ['Harcama %80 üzerinde', 'yellow'];
                }

                return [
                    'id'       => $p->id,
                    'baslik'   => $p->title,
                    'para'     => $p->currency,
                    'butce'    => $butce,
                    'planlanan' => $plan,
                    'harcanan' => $harca,
                    'kalan'    => $butce - $harca,
                    'oran'     => $oran,
                    'uyari'    => $uyari,
                ];
            });

        // 4) Yüksek ve kritik riskler (kapanmamış)
        $riskler = Risk::with('project')
            ->where('status', '!=', 'Kapandı')
            ->where('score', '>=', 10)
            ->orderByDesc('score')
            ->limit(10)
            ->get();

                // 5) Önümüzdeki 30 gün içinde kapanan çağrılar (havuzdakiler + Radar'dakiler)
        $son = $bugun->copy()->addDays(30);

        $havuz = FundingCall::whereNotNull('deadline')
            ->whereDate('deadline', '>=', $bugun)
            ->whereDate('deadline', '<=', $son)
            ->get();

        $degerlendirilenler = Evaluation::whereIn('funding_call_id', $havuz->pluck('id'))
            ->pluck('funding_call_id')->all();

        $radar = ExternalCall::whereNull('funding_call_id')
            ->whereNotNull('deadline')
            ->whereDate('deadline', '>=', $bugun)
            ->whereDate('deadline', '<=', $son)
            ->get();

        $cagrilar = $havuz->map(fn ($c) => [
                'baslik' => $c->title,
                'kurum'  => $c->institution,
                'tarih'  => Carbon::parse($c->deadline),
                'durum'  => in_array($c->id, $degerlendirilenler, true) ? 'degerlendirildi' : 'havuzda',
                'link'   => route('admin.funding_calls.index'),
            ])
            ->concat($radar->map(fn ($c) => [
                'baslik' => $c->title,
                'kurum'  => $c->source,
                'tarih'  => Carbon::parse($c->deadline),
                'durum'  => 'radar',
                'link'   => $c->url,
            ]))
            ->sortBy('tarih')
            ->values()
            ->take(12)
            ->map(function ($c) use ($gun) {
                $c['bitis'] = $c['tarih']->format('d.m.Y');
                $c['kalan'] = $gun($c['tarih']);

                return $c;
            });     

        // 6) Süresi yaklaşan veya geçen projeler (bitişe 60 gün kala)
        $projeTakvimi = Project::whereNotNull('end_date')
            ->whereNotIn('stage', ['Tamamlandı', 'Red', 'Fikir'])
            ->orderBy('end_date')
            ->get()
            ->map(fn ($p) => [
                'id'     => $p->id,
                'baslik' => $p->title,
                'asama'  => $p->stage,
                'bitis'  => Carbon::parse($p->end_date)->format('d.m.Y'),
                'kalan'  => $gun($p->end_date),
            ])
            ->filter(fn ($x) => $x['kalan'] <= 60)
            ->values();

        return view('admin.tower', [
            'gecikenSayisi'  => $gecikenSayisi,
            'yaklasanSayisi' => $yaklasanSayisi,
            'riskSayisi'     => Risk::where('status', '!=', 'Kapandı')->where('score', '>=', 10)->count(),
            'kararlar'       => $kararlar,
            'faaliyetler'    => $faaliyetler,
            'butceler'       => $butceler,
            'riskler'        => $riskler,
            'cagrilar'       => $cagrilar,
            'projeTakvimi'   => $projeTakvimi,
        ]);
    }
}