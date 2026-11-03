<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\Project;
use App\Models\ProjectPartner;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PartnerController extends Controller
{
    private function rules(?Partner $partner = null): array
    {
        return [
            'name'               => ['required', 'string', 'max:255', Rule::unique('partners', 'name')->ignore($partner?->id)],
            'country'            => 'nullable|string|max:100',
            'org_type'           => ['nullable', Rule::in(Partner::TYPES)],
            'sector'             => 'nullable|string|max:255',
            'expertise'          => 'nullable|string',
            'target_group'       => 'nullable|string|max:255',
            'previous_projects'  => 'nullable|string',
            'technical_capacity' => 'nullable|integer|between:1,5',
            'financial_capacity' => 'nullable|integer|between:1,5',
            'experience_level'   => 'nullable|integer|between:1,5',
            'contact_person'     => 'nullable|string|max:255',
            'email'              => 'nullable|email|max:255',
            'phone'              => 'nullable|string|max:50',
            'website'            => 'nullable|string|max:255',
            'notes'              => 'nullable|string',
        ];
    }

    private function attributes(): array
    {
        return [
            'name' => 'Kuruluş adı', 'country' => 'Ülke', 'org_type' => 'Kuruluş türü',
            'email' => 'E-posta', 'technical_capacity' => 'Teknik kapasite',
            'financial_capacity' => 'Mali kapasite', 'experience_level' => 'Proje deneyimi',
        ];
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $country = $request->query('country');
        $type = $request->query('type');
        $projectId = $request->query('project_id');

        $partners = Partner::with('assignments.project')->withCount('assignments')
            ->when($country === '__none', fn ($s) => $s->whereNull('country'))
            ->when($country && $country !== '__none', fn ($s) => $s->where('country', $country))
            ->when($type, fn ($s) => $s->where('org_type', $type))
            ->when($q !== '', function ($s) use ($q) {
                $s->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%$q%")
                      ->orWhere('sector', 'like', "%$q%")
                      ->orWhere('expertise', 'like', "%$q%")
                      ->orWhere('target_group', 'like', "%$q%");
                });
            })
            ->orderBy('name')->get();

        // Eksik / bekleyen işi olanlar önce
        $assignments = ProjectPartner::with(['project', 'partner'])
            ->when($projectId, fn ($s) => $s->where('project_id', $projectId))
            ->orderByRaw("(status = 'Teyit edildi' and documents_status = 'Tamam') asc")
            ->orderByDesc('id')
            ->limit(300)->get();

        $stats = [
            'ortak'    => Partner::count(),
            'ulke'     => Partner::whereNotNull('country')->distinct()->count('country'),
            'bekleyen' => ProjectPartner::whereNotIn('status', ['Teyit edildi', 'Ayrıldı'])->count(),
            'eksik'    => ProjectPartner::where('documents_status', '!=', 'Tamam')->where('status', '!=', 'Ayrıldı')->count(),
        ];

        return view('admin.partners.index', [
            'partners'    => $partners,
            'assignments' => $assignments,
            'stats'       => $stats,
            'projects'    => Project::orderBy('title')->get(['id', 'title', 'currency']),
            'allPartners' => Partner::orderBy('name')->get(['id', 'name', 'country']),
            'countries'   => Partner::whereNotNull('country')->distinct()->orderBy('country')->pluck('country'),
            'q' => $q, 'country' => $country, 'type' => $type, 'projectId' => $projectId,
        ]);
    }

    public function store(Request $request)
    {
        Partner::create($request->validate($this->rules(), [], $this->attributes()));

        return redirect()->route('admin.partners.index')->with('success', 'Ortak kuruluş eklendi.');
    }

    public function edit(Partner $partner)
    {
        $countries = Partner::whereNotNull('country')->distinct()->orderBy('country')->pluck('country');

        return view('admin.partners.edit', compact('partner', 'countries'));
    }

    public function update(Request $request, Partner $partner)
    {
        $partner->update($request->validate($this->rules($partner), [], $this->attributes()));

        return redirect()->route('admin.partners.index')->with('success', 'Ortak kuruluş güncellendi.');
    }

    public function destroy(Partner $partner)
    {
        $partner->delete(); // projelerdeki ortaklık kayıtları da silinir

        return redirect()->route('admin.partners.index')->with('success', 'Ortak kuruluş silindi.');
    }
}