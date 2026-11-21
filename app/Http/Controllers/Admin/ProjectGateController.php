<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\KnowledgeBase;
use App\Models\ProjectGate;
use App\Support\Gates;
use Illuminate\Http\Request;

class ProjectGateController extends Controller
{
    private const YAZANLAR = ['super-admin', 'yonetici', 'uzman', 'mali-idari'];

    private function duzenlenebilir(?ProjectGate $k): bool
    {
        return in_array($k?->status ?? 'Taslak', ['Taslak', 'Düzeltme Gerekli'], true)
            && request()->user()->hasAnyRole(self::YAZANLAR);
    }

    // Tamamlanan madde sayısı ve toplam
    private function ilerleme(array $t, array $items): array
    {
        $say = 0;
        foreach (array_keys($t['maddeler']) as $m) {
            $x = $items[$m] ?? [];
            $tamam = $t['tip'] === 'liste'
                ? ! empty($x['tamam'])
                : filled(trim((string) ($x['not'] ?? '')));
            if ($tamam) {
                $say++;
            }
        }

        return [$say, count($t['maddeler'])];
    }

    public function index(Project $project)
    {
        $kayitlar = ProjectGate::where('project_id', $project->id)->get()->keyBy('gate');

        $kartlar = [];
        foreach (Gates::TANIM as $anahtar => $t) {
            $k = $kayitlar->get($anahtar);
            $kartlar[$anahtar] = [
                'tanim'    => $t,
                'durum'    => $k?->status ?? 'Başlanmadı',
                'ilerleme' => $this->ilerleme($t, $k?->items ?? []),
                'onKosul'  => Gates::onKosul($project, $anahtar),
            ];
        }

        return view('admin.projects.gates', compact('project', 'kartlar'));
    }

    public function show(Project $project, string $gate)
    {
        $kayit = ProjectGate::where('project_id', $project->id)->where('gate', $gate)->first();

        return view('admin.projects.gate', [
            'project'        => $project,
            'gate'           => $gate,
            't'              => Gates::TANIM[$gate],
            'kayit'          => $kayit,
            'items'          => $kayit?->items ?? [],
            'durum'          => $kayit?->status ?? 'Taslak',
            'ipuclari'       => Gates::ipuclari($project, $gate),
            'onKosul'        => Gates::onKosul($project, $gate),
            'duzenlenebilir' => $this->duzenlenebilir($kayit),
        ]);
    }

    public function update(Request $request, Project $project, string $gate)
    {
        $t = Gates::TANIM[$gate];
        $kayit = ProjectGate::firstOrNew(['project_id' => $project->id, 'gate' => $gate]);

        if (! $this->duzenlenebilir($kayit)) {
            return back()->with('error', 'Bu kapı şu an düzenlemeye kapalı (onay bekliyor veya onaylandı).');
        }

        $request->validate([
            'items'         => 'nullable|array',
            'items.*.not'   => 'nullable|string|max:3000',
            'items.*.tamam' => 'nullable|in:1',
        ]);

        $gelen = $request->input('items', []);
        $items = [];
        foreach (array_keys($t['maddeler']) as $m) {
            $items[$m] = [
                'tamam' => $t['tip'] === 'liste' ? ! empty($gelen[$m]['tamam']) : false,
                'not'   => trim((string) ($gelen[$m]['not'] ?? '')),
            ];
        }

        $kayit->fill(['items' => $items, 'status' => $kayit->status ?? 'Taslak'])->save();

        if ($request->input('aksiyon') === 'gonder') {
            if ($engel = Gates::onKosul($project, $gate)) {
                return redirect()->route('admin.projects.gate', [$project->id, $gate])->with('error', $engel);
            }

            [$bitti, $toplam] = $this->ilerleme($t, $items);
            if ($bitti < $toplam) {
                return redirect()->route('admin.projects.gate', [$project->id, $gate])
                    ->with('error', 'Onaya gönderilemedi. Tamamlanmayan madde sayısı: ' . ($toplam - $bitti) . '.');
            }

            $kayit->update(['status' => 'Onay Bekliyor', 'note' => null, 'approved_by' => null, 'approved_at' => null]);

            return redirect()->route('admin.projects.gate', [$project->id, $gate])
                ->with('success', 'Kapı yönetim onayına gönderildi.');
        }

        return redirect()->route('admin.projects.gate', [$project->id, $gate])->with('success', 'Kontrol listesi kaydedildi.');
    }
    // Kapı 7 onaylanınca proje sonuçlarını Kurumsal Hafıza'ya (bilgi bankası) yazar
    private function hafizayaAktar(Project $project, ProjectGate $kayit): void
    {
        $t = Gates::TANIM['kurumsal'];

        $metin = "Program: {$project->program}\n"
            . "Bütçe: {$project->budget} {$project->currency}\n"
            . "Süre: {$project->start_date} - {$project->end_date}\n"
            . "Ortaklar: {$project->partners}\n\n";

        foreach ($t['maddeler'] as $anahtar => $soru) {
            $not = trim((string) ($kayit->items[$anahtar]['not'] ?? ''));
            if ($not !== '') {
                $metin .= $soru . "\n" . $not . "\n\n";
            }
        }

        KnowledgeBase::updateOrCreate(
            ['project_id' => $project->id, 'category' => 'Proje Kapanış Özeti'],
            [
                'title'       => $project->title . ' - Kurumsal Hafıza Kaydı',
                'author'      => request()->user()->name,
                'description' => $metin,
                'folder'      => '15',
                'doc_date'    => now()->toDateString(),
            ]
        );
    }
    public function decide(Request $request, Project $project, string $gate)
    {
        $t = Gates::TANIM[$gate];
        $kayit = ProjectGate::where('project_id', $project->id)->where('gate', $gate)->first();

        $data = $request->validate([
            'karar' => 'required|in:onayla,duzeltme',
            'note'  => 'required_if:karar,duzeltme|nullable|string|max:2000',
        ], ['note.required_if' => 'Düzeltme istemek için bir not yazın.']);

        if (! $kayit) {
            return back()->with('error', 'Önce kontrol listesi doldurulup onaya gönderilmeli.');
        }

        if ($data['karar'] === 'onayla') {
            if ($kayit->status !== 'Onay Bekliyor') {
                return back()->with('error', 'Sadece onay bekleyen kapı onaylanabilir.');
            }

            $kayit->update([
                'status'      => 'Onaylandı',
                'note'        => $data['note'] ?? null,
                'approved_by' => request()->user()->name,
                'approved_at' => now(),
            ]);

            $mesaj = $t['onay'] . ' (Kapı ' . $t['no'] . ').';

            if ($gate === 'kickoff' && in_array($project->stage, ['Kabul', 'Sözleşme'], true)) {
                $project->update(['stage' => 'Uygulama']);
                $mesaj .= ' Proje durumu "Uygulama" yapıldı.';
            }
            if ($gate === 'kapanis' && $project->stage === 'Uygulama') {
                $project->update(['stage' => 'Tamamlandı']);
                $mesaj .= ' Proje durumu "Tamamlandı" yapıldı.';
            }
                        if ($gate === 'kurumsal') {
                $this->hafizayaAktar($project, $kayit);
                $mesaj .= ' Proje bilgileri Kurumsal Hafızaya aktarıldı.';
            }

            return redirect()->route('admin.projects.gate', [$project->id, $gate])->with('success', $mesaj);
        }

        if (! in_array($kayit->status, ['Onay Bekliyor', 'Onaylandı'], true)) {
            return back()->with('error', 'Bu kapı zaten düzenlemeye açık.');
        }

        $kayit->update([
            'status'      => 'Düzeltme Gerekli',
            'note'        => $data['note'],
            'approved_by' => null,
            'approved_at' => null,
        ]);

        return redirect()->route('admin.projects.gate', [$project->id, $gate])
            ->with('success', 'Kapı düzeltme için geri gönderildi.');
    }
}