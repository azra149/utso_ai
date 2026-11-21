<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\FundingCall;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EvaluationController extends Controller
{
    private function rules(): array
    {
        $kurallar = [
            'project_title'   => 'required|string|max:255',
            'evaluator'       => 'required|string|max:255',
            'funding_call_id' => 'nullable|exists:funding_calls,id',
            'demand_id'       => 'nullable|exists:demands,id',
            'decision'        => ['required', Rule::in(Evaluation::DECISIONS)],
            'decision_reason' => 'required_if:decision,NO-GO|nullable|string',
            'notes'           => 'nullable|string',
            'approval_status' => ['nullable', Rule::in(Evaluation::APPROVALS)],
            'approved_by'     => 'nullable|string|max:255',
            'criteria'        => 'required|array',
            'ai_details'      => 'nullable|string',
        ];

        foreach (array_keys(Evaluation::CRITERIA) as $anahtar) {
            $kurallar["criteria.$anahtar"] = ['required', Rule::in(array_keys(Evaluation::ANSWERS))];
        }

        return $kurallar;
    }

    private function messages(): array
    {
        return [
            'criteria.*.required'         => 'Lütfen 15 kriterin hepsini cevaplayın.',
            'criteria.*.in'               => 'Kriter cevapları Evet, Kısmen veya Hayır olmalıdır.',
            'decision_reason.required_if' => 'NO-GO kararında gerekçe yazmak zorunludur.',
        ];
    }

    // Puanı hesaplar, onay alanlarını sadece yetkili rollere bırakır
    private function prepare(array $data): array
    {
        $data['score'] = Evaluation::calculate($data['criteria'])['score'];

        if (! empty($data['ai_details'])) {
            $cozulen = json_decode($data['ai_details'], true);
            $data['ai_details'] = is_array($cozulen) ? $cozulen : null;
        } else {
            $data['ai_details'] = null;
        }

        if (! request()->user()->hasAnyRole(['super-admin', 'yonetici'])) {
            unset($data['approval_status'], $data['approved_by']);
        }

        return $data;
    }

    public function index()
    {
        $evaluations = Evaluation::with(['fundingCall', 'project'])->latest()->get();
        $calls = FundingCall::orderBy('title')->get();

                $ihtiyac = request('ihtiyac') ? \App\Models\Demand::where('status', 'Kabul')->find(request('ihtiyac')) : null;

        return view('admin.evaluations.index', compact('evaluations', 'calls', 'ihtiyac'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages());
        Evaluation::create($this->prepare($data));

        return redirect()->route('admin.evaluations.index')->with('success', 'Ön değerlendirme kaydedildi.');
    }

    public function edit(Evaluation $evaluation)
    {
        $calls = FundingCall::orderBy('title')->get();

        return view('admin.evaluations.edit', compact('evaluation', 'calls'));
    }

    public function update(Request $request, Evaluation $evaluation)
    {
        $data = $request->validate($this->rules(), $this->messages());
        $evaluation->update($this->prepare($data));

        return redirect()->route('admin.evaluations.index')->with('success', 'Değerlendirme güncellendi.');
    }

    public function destroy(Evaluation $evaluation)
    {
        $evaluation->delete();

        return redirect()->route('admin.evaluations.index')->with('success', 'Değerlendirme kaydı silindi.');
    }
}