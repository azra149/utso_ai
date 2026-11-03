<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Risk;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RiskController extends Controller
{
    private function rules(): array
    {
        return [
            'kind'              => ['required', Rule::in(Risk::KINDS)],
            'project_id'        => 'nullable|exists:projects,id',
            'title'             => 'required|string|max:500',
            'description'       => 'nullable|string',
            'probability'       => ['required_if:kind,Risk', 'nullable', 'integer', 'between:1,5'],
            'impact'            => ['required_if:kind,Risk', 'nullable', 'integer', 'between:1,5'],
            'preventive_action' => 'nullable|string',
            'corrective_action' => 'nullable|string',
            'responsible'       => 'nullable|string|max:255',
            'due_date'          => 'nullable|date',
            'status'            => ['required', Rule::in(Risk::STATUSES)],
        ];
    }

    private function messages(): array
    {
        return [
            'probability.required_if' => 'Risk kaydında olasılık seçilmelidir.',
            'impact.required_if'      => 'Risk kaydında etki seçilmelidir.',
        ];
    }

    // Puanı hesaplar. Sorun kayıtlarında olasılık/etki tutulmaz.
    private function prepare(array $data): array
    {
        if ($data['kind'] === 'Risk' && ! empty($data['probability']) && ! empty($data['impact'])) {
            $data['score'] = (int) $data['probability'] * (int) $data['impact'];
        } else {
            $data['score'] = null;
            $data['probability'] = null;
            $data['impact'] = null;
        }

        return $data;
    }

    public function index(Request $request)
    {
        $risks = Risk::with('project')
            ->when($request->filled('kind'), fn ($q) => $q->where('kind', $request->query('kind')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->orderByRaw("status = 'Kapandı' asc")
            ->orderByDesc('score')
            ->orderBy('due_date')
            ->get();

        $projects = Project::orderBy('title')->get(['id', 'title']);

        $acik = fn () => Risk::where('status', '!=', 'Kapandı');

        $acikRisk   = $acik()->where('kind', 'Risk')->count();
        $kritikRisk = $acik()->where('kind', 'Risk')->where('score', '>=', 10)->count();
        $acikSorun  = $acik()->where('kind', 'Sorun')->count();
        $geciken    = $acik()->whereNotNull('due_date')->whereDate('due_date', '<', now())->count();

        return view('admin.risks.index', compact('risks', 'projects', 'acikRisk', 'kritikRisk', 'acikSorun', 'geciken'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages());
        Risk::create($this->prepare($data));

        return redirect()->route('admin.risks.index')->with('success', 'Kayıt eklendi.');
    }

    public function edit(Risk $risk)
    {
        $projects = Project::orderBy('title')->get(['id', 'title']);

        return view('admin.risks.edit', compact('risk', 'projects'));
    }

    public function update(Request $request, Risk $risk)
    {
        $data = $request->validate($this->rules(), $this->messages());
        $risk->update($this->prepare($data));

        return redirect()->route('admin.risks.index')->with('success', 'Kayıt güncellendi.');
    }

    public function destroy(Risk $risk)
    {
        $risk->delete();

        return redirect()->route('admin.risks.index')->with('success', 'Kayıt silindi.');
    }
}