<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demand;
use Illuminate\Http\Request;

class DemandController extends Controller
{
    private function rules(): array
    {
        return [
            'title'                    => 'required|string|max:255',
            'source'                   => 'required|string|max:255',
            'sector'                   => 'required|string|max:255',
            'target_group'             => 'required|string|max:255',
            'priority'                 => 'required|in:Düşük,Orta,Yüksek,Kritik',
            'expected_impact'          => 'nullable|string',
            'project_potential'        => 'nullable|integer|min:0|max:100',
            'potential_funding_source' => 'nullable|string|max:255',
            'description'              => 'nullable|string',
        ];
    }

    public function index()
    {
        $demands = Demand::latest()->get();
        return view('admin.demands.index', compact('demands'));
    }

    public function store(Request $request)
    {
        Demand::create($request->validate($this->rules()));

        return redirect()->route('admin.demands.index')->with('success', 'İhtiyaç başarıyla havuza eklendi.');
    }

    public function edit(Demand $demand)
    {
        return view('admin.demands.edit', compact('demand'));
    }

    public function update(Request $request, Demand $demand)
    {
                $veri = $request->validate($this->rules());
        if ($demand->status === 'Revizyon') {
            $veri['status'] = 'Beklemede';
        }
        $demand->update($veri);

        return redirect()->route('admin.demands.index')->with('success', 'İhtiyaç başarıyla güncellendi.');
    }

    public function destroy(Demand $demand)
    {
        $demand->delete();

        return redirect()->route('admin.demands.index')->with('success', 'İhtiyaç havuzdan silindi.');
    }
}