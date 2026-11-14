<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Project;
use Illuminate\Support\Carbon;

/**
 * Kapı 1 sonrası: yönetim onayı almış GO kararından proje kaydı oluşturur.
 */
class EvaluationProjectController extends Controller
{
    public function store(Evaluation $evaluation)
    {
        if ($evaluation->decision !== 'GO' || $evaluation->approval_status !== 'Onaylandı') {
            return back()->with('error', 'Proje oluşturmak için karar GO ve yönetim onayı "Onaylandı" olmalıdır.');
        }

        $call = $evaluation->fundingCall;

        $satirlar = [];
        if ($call) {
            $satirlar[] = 'Çağrı: ' . $call->title . ($call->institution ? ' (' . $call->institution . ')' : '');
            if ($call->deadline) {
                $satirlar[] = 'Son başvuru tarihi: ' . Carbon::parse($call->deadline)->format('d.m.Y');
            }
        }
                if ($evaluation->demand) {
            $satirlar[] = 'Kaynak ihtiyaç: ' . $evaluation->demand->title . ' (' . $evaluation->demand->source . ')';
        }
        $satirlar[] = 'Ön değerlendirme puanı: ' . ($evaluation->score ?? '-') . '/100';
        if ($evaluation->notes) {
            $satirlar[] = 'Değerlendirme notları: ' . $evaluation->notes;
        }

        $proje = Project::firstOrCreate(
            ['evaluation_id' => $evaluation->id],
            [
                'title'           => $evaluation->project_title,
                'manager'         => request()->user()->name,
                'program'         => $call?->program ?: ($call?->institution ?: 'Belirtilmemiş'),
                'budget'          => 0,
                'currency'        => 'TRY',
                'stage'           => 'Hazırlanıyor',
                'role'            => 'Proje Sahibi',
                'description'     => implode("\n", $satirlar),
                'funding_call_id' => $call?->id,
            ]
        );

        if (! $proje->wasRecentlyCreated) {
            return redirect()->route('admin.projects.edit', $proje)
                ->with('success', 'Bu değerlendirmeden daha önce proje oluşturulmuş. Mevcut proje açıldı.');
        }

        return redirect()->route('admin.projects.edit', $proje)
            ->with('success', 'Proje oluşturuldu. Şimdi bilgilerini tamamlayın (yönetici, bütçe, tarihler).');
    }
}