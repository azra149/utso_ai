<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    private function rules(): array
    {
        return [
            'project_id'         => 'required|exists:projects,id',
            'work_package_id'    => 'nullable|exists:work_packages,id',
            'title'              => 'required|string|max:255',
            'assigned_to'        => 'required|string|max:255',
            'start_date'         => 'nullable|date',
            'due_date'           => 'nullable|date|after_or_equal:start_date',
            'progress'           => 'required|integer|min:0|max:100',
            'status'             => ['required', Rule::in(Task::STATUSES)],
            'planned_budget'     => 'nullable|numeric|min:0',
            'actual_spent'       => 'nullable|numeric|min:0',
            'deliverable'        => 'nullable|string|max:500',
            'deliverable_status' => ['required', Rule::in(Task::DELIVERABLE_STATUSES)],
            'indicator'          => 'nullable|string|max:255',
            'indicator_target'   => 'nullable|numeric|min:0',
            'indicator_actual'   => 'nullable|numeric|min:0',
            'evidence'           => 'nullable|string',
            'description'        => 'nullable|string',
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate($this->rules());

        $data['planned_budget'] = $data['planned_budget'] ?? 0;
        $data['actual_spent'] = $data['actual_spent'] ?? 0;
        $data['evidence_collected'] = $request->boolean('evidence_collected');

        // Tamamlandı seçilen görev %100 olur
        if ($data['status'] === 'Tamamlandı') {
            $data['progress'] = 100;
        }

        return $data;
    }

    public function index(Request $request)
    {
        $projectId = $request->query('project_id');
        $status = $request->query('status');
        $onlyLate = $request->boolean('late');
        $today = now()->toDateString();

        // Üstteki sayılar: seçili projeye göre (proje seçilmediyse hepsi)
        $scope = fn () => Task::query()->when($projectId, fn ($q) => $q->where('project_id', $projectId));

        $stats = [
            'toplam'  => $scope()->count(),
            'devam'   => $scope()->where('status', 'Devam Ediyor')->count(),
            'geciken' => $scope()->where('status', '!=', 'Tamamlandı')->whereNotNull('due_date')->whereDate('due_date', '<', $today)->count(),
            'tamam'   => $scope()->where('status', 'Tamamlandı')->count(),
            'kanit'   => $scope()->where('status', 'Tamamlandı')->where('evidence_collected', false)->count(),
        ];

        // Bütçe özeti sadece bir proje seçiliyse (para birimleri karışmasın diye)
        $butce = null;
        if ($projectId && ($proje = Project::find($projectId))) {
            $planlanan = (float) $scope()->sum('planned_budget');
            $gerceklesen = (float) $scope()->sum('actual_spent');
            $butce = [
                'planned' => $planlanan,
                'actual'  => $gerceklesen,
                'left'    => $planlanan - $gerceklesen,
                'symbol'  => Project::CURRENCIES[$proje->currency] ?? $proje->currency,
            ];
        }

        $tasks = Task::with('project')
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($onlyLate, function ($q) use ($today) {
                $q->where('status', '!=', 'Tamamlandı')->whereNotNull('due_date')->whereDate('due_date', '<', $today);
            })
            ->orderByRaw("status = 'Tamamlandı' asc")
            ->orderByRaw('due_date is null asc')
            ->orderBy('due_date')
            ->get();

        $projects = Project::orderBy('title')->get(['id', 'title', 'currency']);

        return view('admin.tasks.index', compact('tasks', 'projects', 'stats', 'butce', 'projectId', 'status', 'onlyLate'));
    }

    public function store(Request $request)
    {
        Task::create($this->validated($request));

        return redirect()->route('admin.tasks.index')->with('success', 'Görev / faaliyet eklendi.');
    }

    public function edit(Task $task)
    {
        $projects = Project::orderBy('title')->get(['id', 'title', 'currency']);

        return view('admin.tasks.edit', compact('task', 'projects'));
    }

    public function update(Request $request, Task $task)
    {
        $task->update($this->validated($request));

        return redirect()->route('admin.tasks.index')->with('success', 'Görev güncellendi.');
    }

    public function destroy(Task $task)
    {
        $task->delete();

        return redirect()->route('admin.tasks.index')->with('success', 'Görev silindi.');
    }
}