<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\Project;
use App\Models\ProjectPartner;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectPartnerController extends Controller
{
    private function validated(Request $request, ?ProjectPartner $mevcut = null): array
    {
        return $request->validate([
            'project_id' => 'required|exists:projects,id',
            'partner_id' => [
                'required', 'exists:partners,id',
                Rule::unique('project_partners', 'partner_id')
                    ->where('project_id', $request->input('project_id'))
                    ->ignore($mevcut?->id),
            ],
            'role'             => ['required', Rule::in(ProjectPartner::ROLES)],
            'work_packages'    => 'nullable|string',
            'budget_share'     => 'nullable|numeric|min:0',
            'status'           => ['required', Rule::in(ProjectPartner::STATUSES)],
            'documents_status' => ['required', Rule::in(ProjectPartner::DOC_STATUSES)],
            'note'             => 'nullable|string',
        ], [
            'partner_id.unique' => 'Bu kuruluş bu projeye zaten ortak olarak eklenmiş.',
        ], [
            'project_id' => 'Proje', 'partner_id' => 'Ortak kuruluş', 'role' => 'Rol',
            'status' => 'Ortaklık aşaması', 'documents_status' => 'Belge durumu', 'budget_share' => 'Bütçe payı',
        ]);
    }

    private function geri(array $data, string $mesaj)
    {
        return redirect(route('admin.partners.index', ['project_id' => $data['project_id']]) . '#matris')
            ->with('success', $mesaj);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        ProjectPartner::create($data);

        return $this->geri($data, 'Ortaklık kaydı eklendi.');
    }

    public function edit(ProjectPartner $projectPartner)
    {
        return view('admin.project_partners.edit', [
            'projectPartner' => $projectPartner,
            'projects'       => Project::orderBy('title')->get(['id', 'title', 'currency']),
            'allPartners'    => Partner::orderBy('name')->get(['id', 'name', 'country']),
        ]);
    }

    public function update(Request $request, ProjectPartner $projectPartner)
    {
        $data = $this->validated($request, $projectPartner);
        $projectPartner->update($data);

        return $this->geri($data, 'Ortaklık kaydı güncellendi.');
    }

    public function destroy(ProjectPartner $projectPartner)
    {
        $projeId = $projectPartner->project_id;
        $projectPartner->delete();

        return redirect(route('admin.partners.index', ['project_id' => $projeId]) . '#matris')
            ->with('success', 'Ortaklık kaydı silindi.');
    }
}