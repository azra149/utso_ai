<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demand;
use App\Models\Evaluation;
use Illuminate\Http\Request;

/**
 * Kapı 0: İhtiyaç Kabulü (kabul / ret / revizyon kararı ve öncelik puanı)
 */
class DemandDecisionController extends Controller
{
    public function show(Demand $demand)
    {
        return view('admin.demands.decision', [
            'demand'      => $demand,
            'oneri'       => $demand->oneriDokumu(),
            'degerlendirmeler' => Evaluation::where('demand_id', $demand->id)->latest()->get(),
        ]);
    }

    public function decide(Request $request, Demand $demand)
    {
        $data = $request->validate([
            'karar'          => 'required|in:Kabul,Ret,Revizyon',
            'priority_score' => 'required|integer|min:0|max:100',
            'decision_note'  => 'required_if:karar,Ret,Revizyon|nullable|string|max:2000',
        ], [
            'decision_note.required_if' => 'Ret veya revizyon kararında gerekçe yazmak zorunludur.',
        ]);

        $demand->update([
            'status'         => $data['karar'],
            'priority_score' => $data['priority_score'],
            'decision_note'  => $data['decision_note'] ?? null,
            'decided_by'     => request()->user()->name,
            'decided_at'     => now(),
        ]);

        $mesajlar = [
            'Kabul'    => 'İhtiyaç kabul edildi (Kapı 0). Şimdi ön değerlendirmeye aktarabilirsiniz.',
            'Ret'      => 'İhtiyaç reddedildi.',
            'Revizyon' => 'İhtiyaç revizyon için geri gönderildi. Düzenlenince tekrar karar bekleyecek.',
        ];

        return redirect()->route('admin.demands.decision', $demand->id)->with('success', $mesajlar[$data['karar']]);
    }
}