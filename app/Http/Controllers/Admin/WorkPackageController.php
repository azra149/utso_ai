<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\WorkPackage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkPackageController extends Controller
{
    private function rules(Request $request, ?WorkPackage $wp = null): array
    {
        return [
            'project_id'  => 'required|exists:projects,id',
            'code'        => [
                'required', 'string', 'max:20',
                Rule::unique('work_packages', 'code')
                    ->where('project_id', $request->input('project_id'))
                    ->ignore($wp?->id),
            ],
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'lead'        => 'nullable|string|max:255',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date|after_or_equal:start_date',
        ];
    }

    private function messages(): array
    {
        return ['code.unique' => 'Bu projede aynı kodlu bir iş paketi zaten var.'];
    }

    public function index(Request $request)
    {
        $packages = WorkPackage::with(['project', 'tasks'])
            ->when($request->filled('project_id'), fn ($q) => $q->where('project_id', $request->query('project_id')))
            ->orderBy('project_id')
            ->orderBy('code')
            ->get();

        $projects = Project::orderBy('title')->get(['id', 'title']);

        return view('admin.work_packages.index', compact('packages', 'projects'));
    }

    public function store(Request $request)
    {
        WorkPackage::create($request->validate($this->rules($request), $this->messages()));

        return redirect()->route('admin.work_packages.index')->with('success', 'İş paketi eklendi.');
    }

    public function edit(WorkPackage $work_package)
    {
        $projects = Project::orderBy('title')->get(['id', 'title']);

        return view('admin.work_packages.edit', ['wp' => $work_package, 'projects' => $projects]);
    }

    public function update(Request $request, WorkPackage $work_package)
    {
        $work_package->update($request->validate($this->rules($request, $work_package), $this->messages()));

        return redirect()->route('admin.work_packages.index')->with('success', 'İş paketi güncellendi.');
    }

    public function destroy(WorkPackage $work_package)
    {
        $work_package->delete();

        return redirect()->route('admin.work_packages.index')->with('success', 'İş paketi silindi. Bağlı faaliyetler silinmedi, sadece iş paketi bağları kalktı.');
    }
}