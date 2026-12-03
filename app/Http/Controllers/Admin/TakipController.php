<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Services\TakipServisi;
use Illuminate\Http\Request;

class TakipController extends Controller
{
    // Genel Sekreterlik görünümü: üst düzey özet
    public function ozet(TakipServisi $servis)
    {
        $satirlar = Project::whereNotIn('stage', TakipServisi::ASAMA_DISI)->orderBy('title')->get()
            ->map(fn ($p) => ['proje' => $p, 'durum' => $servis->projeDurumu($p), 'asama' => $servis->asama($p), 'son' => $servis->sonGuncelleme($p)])
            ->sortBy(fn ($s) => $s['durum']['oncelik'])
            ->values();

        return view('admin.takip.ozet', [
            'satirlar' => $satirlar,
            'sayilar'  => $satirlar->groupBy(fn ($s) => $s['durum']['oncelik'])->map->count(),
        ]);
    }

    // Birim / Bölüm görünümü: operasyonel detay
    public function birim(Request $request, TakipServisi $servis)
    {
        $projeler = Project::whereNotIn('stage', TakipServisi::ASAMA_DISI)->orderBy('title')->get();
        $secili = $projeler->firstWhere('id', (int) $request->query('proje')) ?? $projeler->first();

        return view('admin.takip.birim', [
            'projeler' => $projeler,
            'secili'   => $secili,
            'gorevler' => $secili
                ? Task::where('project_id', $secili->id)->orderByRaw('due_date is null')->orderBy('due_date')->get()
                : collect(),
            'durum'    => $secili ? $servis->projeDurumu($secili) : null,
        ]);
    }

    // Birim ekranından görev güncelleme (özet ekranına otomatik yansır)
    public function gorevGuncelle(Request $request, Task $task)
    {
        $data = $request->validate([
            'status'   => 'required|in:' . implode(',', Task::STATUSES),
            'due_date' => 'nullable|date',
        ]);

        $guncelle = [
            'status'             => $data['status'],
            'due_date'           => $data['due_date'] ?? null,
            'evidence_collected' => $request->boolean('evidence_collected'),
        ];
        if ($data['status'] === 'Tamamlandı') {
            $guncelle['progress'] = 100;
        }
        $task->update($guncelle);

        return redirect()->route('admin.takip.birim', ['proje' => $task->project_id])
            ->with('success', 'Görev güncellendi; Genel Sekreterlik özetine yansıdı.');
    }

    // Birim ekranından proje bilgisi güncelleme
    public function projeGuncelle(Request $request, Project $project)
    {
        $data = $request->validate([
            'next_action'      => 'nullable|string|max:500',
            'next_report_date' => 'nullable|date',
            'interim_report_date' => 'nullable|date',
            'final_report_date' => 'nullable|date',
            'unit'             => 'nullable|string|max:255',
        ]);

        $project->update($data);

        return redirect()->route('admin.takip.birim', ['proje' => $project->id])
            ->with('success', 'Proje bilgisi güncellendi.');
    }
}
