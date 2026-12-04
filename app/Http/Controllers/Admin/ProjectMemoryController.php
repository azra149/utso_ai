<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectMemory;
use Illuminate\Http\Request;

class ProjectMemoryController extends Controller
{
    public function edit(Project $project)
    {
        return view('admin.projects.memory', [
            'project'        => $project,
            'kayit'          => ProjectMemory::firstOrNew(['project_id' => $project->id]),
            'durumlar'       => ProjectMemory::SERVICE_STATUSES,
            'duzenlenebilir' => request()->user()->hasAnyRole(['super-admin', 'yonetici', 'uzman']),
        ]);
    }

    public function update(Request $request, Project $project)
    {
        $veri = $request->validate([
            'achievements'       => 'nullable|string|max:5000',
            'problems'           => 'nullable|string|max:5000',
            'lessons'            => 'nullable|string|max:5000',
            'experts'            => 'nullable|string|max:3000',
            'training_materials' => 'nullable|string|max:3000',
            'new_ideas'          => 'nullable|string|max:3000',
            'sample_documents'   => 'nullable|string|max:3000',
            'service_status'     => 'required|in:' . implode(',', ProjectMemory::SERVICE_STATUSES),
            'service_name'       => 'nullable|string|max:255',
            'service_start'      => 'nullable|date',
            'service_note'       => 'nullable|string|max:3000',
        ]);

        ProjectMemory::updateOrCreate(['project_id' => $project->id], $veri);

        return redirect()->route('admin.projects.memory', $project)
            ->with('success', 'Proje hafıza kartı kaydedildi.');
    }
}