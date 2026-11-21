<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectPartner;
use Illuminate\Http\Request;

/**
 * Aşama 4: Proje Konsept Dosyası + Kapı 2 (Proje Tasarım Onayı)
 */
class ProjectDesignController extends Controller
{
    public const ZORUNLU = [
        'problem'             => 'Problem',
        'need'                => 'İhtiyaç',
        'general_objective'   => 'Genel amaç',
        'specific_objectives' => 'Özel amaçlar',
        'target_group'        => 'Hedef grup',
        'expected_outputs'    => 'Çıktılar',
        'expected_results'    => 'Sonuçlar',
        'indicators'          => 'Göstergeler',
        'expected_impact'     => 'Etki',
    ];

    public const ISTEGE_BAGLI = [
        'stakeholders'        => 'Paydaş analizi',
        'assumptions'         => 'Varsayımlar',
        'sustainability_plan' => 'Sürdürülebilirlik',
        'dissemination_plan'  => 'Yaygınlaştırma',
        'visibility_plan'     => 'Görünürlük',
                'methodology'         => 'Metodoloji (yöntem ve yaklaşım)',
        'management_plan'     => 'Yönetim ve organizasyon yapısı',
        'communication_plan'  => 'İletişim planı',
        'milestones'          => 'Kilometre taşları',
    ];

    private function duzenlenebilir(Project $p): bool
    {
        return in_array($p->design_status, ['Taslak', 'Düzeltme Gerekli'], true)
            && request()->user()->hasAnyRole(['super-admin', 'yonetici', 'uzman']);
    }

    // Kapı 2 ön kontrolü (kural tabanlı)
    private function kontroller(Project $p): array
    {
        $liste = [];

        foreach (self::ZORUNLU as $alan => $ad) {
            $liste[] = ['ad' => $ad . ' yazılmış', 'tamam' => filled(trim((string) $p->{$alan})), 'zorunlu' => true];
        }

        $faaliyet = $p->tasks()->count();
        $faaliyetButce = (float) $p->tasks()->sum('planned_budget');
        $butce = (float) $p->budget;

        $liste[] = ['ad' => 'En az 1 faaliyet tanımlı (' . $faaliyet . ' adet)', 'tamam' => $faaliyet > 0, 'zorunlu' => true];
        $liste[] = ['ad' => 'Proje bütçesi girilmiş', 'tamam' => $butce > 0, 'zorunlu' => true];
        $liste[] = [
            'ad'      => 'Başlangıç ve bitiş tarihi girilmiş, bitiş başlangıçtan önce değil',
            'tamam'   => (bool) ($p->start_date && $p->end_date && $p->end_date >= $p->start_date),
            'zorunlu' => true,
        ];
        $liste[] = [
            'ad'      => 'Faaliyet bütçeleri toplamı (' . number_format($faaliyetButce, 0, ',', '.') . ') proje bütçesini aşmıyor',
            'tamam'   => $butce <= 0 || $faaliyetButce <= $butce,
            'zorunlu' => true,
        ];

        $ortak = ProjectPartner::where('project_id', $p->id)->count();
        $liste[] = [
            'ad'      => 'Projeye bağlı ortak var (' . $ortak . ' adet). Çağrıda ortaklık şartı varsa gereklidir',
            'tamam'   => $ortak > 0,
            'zorunlu' => false,
        ];

        foreach (self::ISTEGE_BAGLI as $alan => $ad) {
            $liste[] = ['ad' => $ad . ' yazılmış (önerilir)', 'tamam' => filled(trim((string) $p->{$alan})), 'zorunlu' => false];
        }

        return $liste;
    }

    private function eksikler(Project $p): string
    {
        return collect($this->kontroller($p))
            ->where('zorunlu', true)->where('tamam', false)
            ->pluck('ad')->implode('; ');
    }

    public function edit(Project $project)
    {
        return view('admin.projects.design', [
            'project'        => $project,
            'kontroller'     => $this->kontroller($project),
            'duzenlenebilir' => $this->duzenlenebilir($project),
            'zorunlu'        => self::ZORUNLU,
            'istegeBagli'    => self::ISTEGE_BAGLI,
        ]);
    }

    public function update(Request $request, Project $project)
    {
        if (! $this->duzenlenebilir($project)) {
            return back()->with('error', 'Tasarım şu an düzenlemeye kapalı (onay bekliyor veya onaylandı).');
        }

        $kurallar = [];
        foreach (array_merge(array_keys(self::ZORUNLU), array_keys(self::ISTEGE_BAGLI)) as $alan) {
            $kurallar[$alan] = 'nullable|string|max:6000';
        }
        $project->update($request->validate($kurallar));

        if ($request->input('aksiyon') === 'gonder') {
            $eksik = $this->eksikler($project->fresh());
            if ($eksik !== '') {
                return redirect()->route('admin.projects.design', $project)
                    ->with('error', 'Onaya gönderilemedi. Eksikler: ' . $eksik . '.');
            }

            $project->update([
                'design_status'      => 'Onay Bekliyor',
                'design_note'        => null,
                'design_approved_by' => null,
                'design_approved_at' => null,
            ]);

            return redirect()->route('admin.projects.design', $project)
                ->with('success', 'Tasarım yönetim onayına gönderildi.');
        }

        return redirect()->route('admin.projects.design', $project)->with('success', 'Tasarım taslağı kaydedildi.');
    }

    public function decide(Request $request, Project $project)
    {
        $data = $request->validate([
            'karar' => 'required|in:onayla,duzeltme',
            'note'  => 'required_if:karar,duzeltme|nullable|string|max:2000',
        ], ['note.required_if' => 'Düzeltme istemek için bir not yazın.']);

        if ($data['karar'] === 'onayla') {
            if ($project->design_status !== 'Onay Bekliyor') {
                return back()->with('error', 'Sadece onay bekleyen tasarım onaylanabilir.');
            }
            $eksik = $this->eksikler($project);
            if ($eksik !== '') {
                return back()->with('error', 'Zorunlu kontroller eksik: ' . $eksik . '.');
            }

            $project->update([
                'design_status'      => 'Onaylandı',
                'design_note'        => $data['note'] ?? null,
                'design_approved_by' => request()->user()->name,
                'design_approved_at' => now(),
            ]);

            return redirect()->route('admin.projects.design', $project)
                ->with('success', 'Proje tasarımı onaylandı (Kapı 2).');
        }

        if (! in_array($project->design_status, ['Onay Bekliyor', 'Onaylandı'], true)) {
            return back()->with('error', 'Bu tasarım zaten düzenlemeye açık.');
        }

        $project->update([
            'design_status'      => 'Düzeltme Gerekli',
            'design_note'        => $data['note'],
            'design_approved_by' => null,
            'design_approved_at' => null,
        ]);

        return redirect()->route('admin.projects.design', $project)
            ->with('success', 'Tasarım düzeltme için geri gönderildi.');
    }
}