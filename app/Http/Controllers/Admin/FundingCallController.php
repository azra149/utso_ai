<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FundingCall;
use Illuminate\Http\Request;

class FundingCallController extends Controller
{
    private function rules(): array
    {
        return [
            'title'                    => 'required|string|max:255',
            'institution'              => 'required|string|max:255',
            'program'                  => 'nullable|string|max:255',
            'deadline'                 => 'required|date',
            'start_date'               => 'nullable|date',
            'status'                   => 'required|in:Açık,Yakında,Değerlendirmede,Kapalı,Süresi Doldu',
            'budget'                   => 'nullable|string|max:255',
            'support_per_project'      => 'nullable|string|max:255',
            'support_rate'             => 'nullable|string|max:100',
            'cofinancing_rate'         => 'nullable|string|max:100',
            'duration'                 => 'nullable|string|max:100',
            'eligible_applicants'      => 'nullable|string',
            'partnership_requirements' => 'nullable|string',
            'priorities'               => 'nullable|string',
            'eligible_activities'      => 'nullable|string',
            'eligible_costs'           => 'nullable|string',
            'suitability_score'        => 'nullable|integer|min:0|max:100',
            'member_benefit'           => 'nullable|in:Düşük,Orta,Yüksek',
            'description'              => 'nullable|string',
        ];
    }

    public function index()
    {
        // Kapanmış çağrılar en alta, diğerleri son başvuru tarihine göre
        $calls = FundingCall::orderByRaw("status in ('Kapalı','Süresi Doldu') asc")->orderBy('deadline')->get();
        return view('admin.funding_calls.index', compact('calls'));
    }

    public function store(Request $request)
    {
        FundingCall::create($request->validate($this->rules()));

        return redirect()->route('admin.funding_calls.index')->with('success', 'Fon / çağrı kaydedildi.');
    }

    public function edit(FundingCall $fundingCall)
    {
        return view('admin.funding_calls.edit', compact('fundingCall'));
    }

    public function update(Request $request, FundingCall $fundingCall)
    {
        $fundingCall->update($request->validate($this->rules()));

        return redirect()->route('admin.funding_calls.index')->with('success', 'Fon / çağrı güncellendi.');
    }

    public function destroy(FundingCall $fundingCall)
    {
        $fundingCall->delete();

        return redirect()->route('admin.funding_calls.index')->with('success', 'Fon / çağrı silindi.');
    }
}