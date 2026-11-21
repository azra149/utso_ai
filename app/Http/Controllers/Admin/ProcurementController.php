<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Procurement;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProcurementController extends Controller
{
    private function rules(): array
    {
        return [
            'project_id'      => 'required|exists:projects,id',
            'title'           => 'required|string|max:255',
            'method'          => ['required', Rule::in(Procurement::METHODS)],
            'estimated_cost'  => 'nullable|numeric|min:0',
            'offer_count'     => 'nullable|integer|min:0|max:50',
            'vendor'          => 'nullable|string|max:255',
            'contract_amount' => 'nullable|numeric|min:0',
            'planned_date'    => 'nullable|date',
            'delivery_date'   => 'nullable|date',
            'status'          => ['required', Rule::in(Procurement::STATUSES)],
            'note'            => 'nullable|string',
        ];
    }

    private function prepare(array $data): array
    {
        $data['estimated_cost'] = $data['estimated_cost'] ?? 0;
        $data['offer_count'] = $data['offer_count'] ?? 0;

        return $data;
    }

    public function index(Request $request)
    {
        $kapali = ['Teslim edildi', 'Ödendi', 'İptal'];

        $procurements = Procurement::with('project')
            ->when($request->filled('project_id'), fn ($q) => $q->where('project_id', $request->query('project_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->orderByRaw("status in ('Teslim edildi','Ödendi','İptal') asc")
            ->orderBy('planned_date')
            ->get();

        $projects = Project::orderBy('title')->get(['id', 'title', 'currency']);

        $toplam = Procurement::count();
        $devam = Procurement::whereNotIn('status', $kapali)->count();
        $geciken = Procurement::whereNotIn('status', $kapali)->whereNotNull('planned_date')->whereDate('planned_date', '<', now())->count();
        $tamam = Procurement::whereIn('status', ['Teslim edildi', 'Ödendi'])->count();

        return view('admin.procurements.index', compact('procurements', 'projects', 'toplam', 'devam', 'geciken', 'tamam'));
    }

    public function store(Request $request)
    {
        Procurement::create($this->prepare($request->validate($this->rules())));

        return redirect()->route('admin.procurements.index')->with('success', 'Satın alma kaydı eklendi.');
    }

    public function edit(Procurement $procurement)
    {
        $projects = Project::orderBy('title')->get(['id', 'title', 'currency']);

        return view('admin.procurements.edit', compact('procurement', 'projects'));
    }

    public function update(Request $request, Procurement $procurement)
    {
        $procurement->update($this->prepare($request->validate($this->rules())));

        return redirect()->route('admin.procurements.index')->with('success', 'Satın alma kaydı güncellendi.');
    }

    public function destroy(Procurement $procurement)
    {
        $procurement->delete();

        return redirect()->route('admin.procurements.index')->with('success', 'Satın alma kaydı silindi.');
    }
}