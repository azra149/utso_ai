<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectContract;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectContractController extends Controller
{
    public function index(Project $project)
    {
        return view('admin.projects.contracts', [
            'project'        => $project,
            'kayitlar'       => ProjectContract::where('project_id', $project->id)->orderBy('signed_date')->orderBy('id')->get(),
            'turler'         => ProjectContract::KINDS,
            'durumlar'       => ProjectContract::STATUSES,
            'duzenlenebilir' => request()->user()->hasAnyRole(['super-admin', 'yonetici', 'uzman', 'mali-idari']),
        ]);
    }

    public function store(Request $request, Project $project)
    {
        $veri = $request->validate([
            'kind'         => ['required', Rule::in(ProjectContract::KINDS)],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'signed_date'  => ['nullable', 'date'],
            'start_date'   => ['nullable', 'date'],
            'end_date'     => ['nullable', 'date', $request->filled('start_date') ? 'after_or_equal:start_date' : 'date'],
            'amount'       => ['nullable', 'numeric', 'min:0'],
            'status'       => ['required', Rule::in(ProjectContract::STATUSES)],
            'note'         => ['nullable', 'string', 'max:2000'],
        ], [
            'end_date.after_or_equal' => 'Bitiş tarihi başlangıç tarihinden önce olamaz.',
        ]);

        $veri['project_id'] = $project->id;
        ProjectContract::create($veri);

        return redirect()->route('admin.projects.contracts', $project)->with('success', 'Sözleşme kaydı eklendi.');
    }

    public function update(Request $request, ProjectContract $contract)
    {
        $veri = $request->validate(['status' => ['required', Rule::in(ProjectContract::STATUSES)]]);
        $contract->update($veri);

        return redirect()->route('admin.projects.contracts', $contract->project_id)->with('success', 'Durum güncellendi.');
    }

    public function destroy(ProjectContract $contract)
    {
        $projeId = $contract->project_id;
        $contract->delete();

        return redirect()->route('admin.projects.contracts', $projeId)->with('success', 'Sözleşme kaydı silindi.');
    }
}