<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\StoreProjectRequest;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->query('q');

        $projects = Project::query()->with('strategicGoal')
            ->when($request->filled('stage'), fn ($sorgu) => $sorgu->where('stage', $request->query('stage')))
            ->when($request->filled('q'), function ($sorgu) use ($q) {
                $sorgu->where(function ($w) use ($q) {
                    $w->where('title', 'like', "%$q%")
                      ->orWhere('code', 'like', "%$q%")
                      ->orWhere('program', 'like', "%$q%")
                      ->orWhere('manager', 'like', "%$q%");
                });
            })
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        return view('admin.projects.index', compact('projects'));
    }

    public function store(StoreProjectRequest $request)
    {
        $data = $request->validated();
        $data['budget'] = $data['budget'] ?? 0;

        Project::create($data);

        return redirect()->route('admin.projects.index')->with('success', 'Yeni proje eklendi.');
    }

    public function edit(Project $project)
    {
        return view('admin.projects.edit', compact('project'));
    }

    public function update(Request $request, Project $project)
    {
        $data = $request->validate((new StoreProjectRequest())->rules());
        $data['budget'] = $data['budget'] ?? 0;

        $project->update($data);

        return redirect()->route('admin.projects.index')->with('success', 'Proje bilgileri güncellendi.');
    }

    public function destroy(Project $project)
    {
        $project->delete();

        return redirect()->route('admin.projects.index')->with('success', 'Proje sistemden silindi.');
    }

    public function exportCsv()
    {
        $projects = Project::orderBy('id')->get();
        $filename = 'proje_portfoyu_' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=$filename",
        ];

        $callback = function () use ($projects) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['ID', 'Kod', 'Proje Başlığı', 'Program', 'Proje Sahibi', 'UTSO Rolü', 'Bütçe', 'Para Birimi', 'Durum', 'Başlangıç', 'Bitiş', 'Sözleşme', 'Ortaklar'], ';');

            foreach ($projects as $p) {
                fputcsv($file, [
                    $p->id, $p->code, $p->title, $p->program, $p->manager, $p->role,
                    $p->budget, $p->currency, $p->stage, $p->start_date, $p->end_date,
                    $p->contract_date, $p->partners,
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}