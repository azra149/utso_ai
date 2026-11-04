<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Analysis;
use App\Models\Partner;
use App\Models\Project;
use App\Models\ProjectPartner;
use App\Models\Risk;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Ajan 3 sonucunu (belge analizi) kontrol edildikten sonra seçilen projeye aktarır:
 * faaliyetler -> görevler, riskler -> risk kaydı, partnerler -> proje ortakları, toplam bütçe -> proje bütçesi.
 * Aynı kayıt zaten varsa tekrar oluşturulmaz.
 */
class AnalysisTransferController extends Controller
{
    public function aktar(Request $request, Analysis $analysis)
    {
        abort_unless($analysis->type === 'belge', 404);

        $data = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'faaliyet'   => ['nullable', 'array'],
            'faaliyet.*' => ['integer', 'min:0'],
            'risk'       => ['nullable', 'array'],
            'risk.*'     => ['integer', 'min:0'],
            'partner'    => ['nullable', 'array'],
            'partner.*'  => ['integer', 'min:0'],
            'butce'      => ['nullable', 'boolean'],
        ], [
            'project_id.required' => 'Aktarılacak projeyi seçin.',
            'project_id.exists'   => 'Seçilen proje bulunamadı.',
        ]);

        $secilen = count($data['faaliyet'] ?? []) + count($data['risk'] ?? []) + count($data['partner'] ?? []) + (empty($data['butce']) ? 0 : 1);
        if ($secilen === 0) {
            return back()->withInput()->with('ai_hata', 'Aktarılacak en az bir madde seçin.');
        }

        $proje = Project::findOrFail($data['project_id']);
        $s = $analysis->result ?? [];
        $sayi = ['gorev' => 0, 'risk' => 0, 'partner' => 0, 'butce' => 0, 'atlanan' => 0];

        DB::transaction(function () use (&$sayi, $data, $proje, $s, $analysis) {
            foreach (array_unique($data['faaliyet'] ?? []) as $i) {
                $f = $s['faaliyetler'][$i] ?? null;
                if (is_array($f)) {
                    $this->gorevOlustur($proje, $f, $analysis, $sayi);
                }
            }

            foreach (array_unique($data['risk'] ?? []) as $i) {
                $r = $s['riskler'][$i] ?? null;
                if (is_array($r)) {
                    $this->riskOlustur($proje, $r, $analysis, $sayi);
                }
            }

            foreach (array_unique($data['partner'] ?? []) as $i) {
                $p = $s['partnerler'][$i] ?? null;
                if (is_array($p)) {
                    $this->partnerOlustur($proje, $p, $analysis, $sayi);
                }
            }

            if (! empty($data['butce'])) {
                $this->butceYaz($proje, $s['butce'] ?? [], $sayi);
            }
        });

        $sonuc = $analysis->result ?? [];
        $sonuc['aktarimlar'][] = [
            'proje_id'  => $proje->id,
            'proje'     => $proje->title,
            'tarih'     => now()->format('d.m.Y H:i'),
            'kullanici' => optional(auth()->user())->name,
            'sayilar'   => $sayi,
        ];
        $analysis->result = $sonuc;
        $analysis->status = 'Onaylandı';
        $analysis->save();

        $mesaj = 'Aktarıldı: ' . $sayi['gorev'] . ' görev, ' . $sayi['risk'] . ' risk, ' . $sayi['partner'] . ' partner'
            . ($sayi['butce'] ? ', proje bütçesi' : '') . '.';
        if ($sayi['atlanan'] > 0) {
            $mesaj .= ' ' . $sayi['atlanan'] . ' madde zaten kayıtlı olduğu veya uygulanamadığı için atlandı.';
        }

        return back()->with('success', $mesaj);
    }

    public function reddet(Analysis $analysis)
    {
        abort_unless($analysis->type === 'belge', 404);

        $analysis->status = 'Reddedildi';
        $analysis->save();

        return back()->with('success', 'Analiz reddedildi olarak işaretlendi. Hiçbir kayıt aktarılmadı.');
    }

    // ---------- Aktarım yardımcıları ----------

    private function metin($deger, int $uzunluk): string
    {
        return is_scalar($deger) ? mb_substr(trim((string) $deger), 0, $uzunluk) : '';
    }

    // Kaynak alıntısını ve doğrulama durumunu açıklamaya ekler (izlenebilirlik)
    private function aciklama(array $x, Analysis $a, string $ek = ''): string
    {
        $parca = [];
        $ana = $this->metin($x['aciklama'] ?? '', 600);
        if ($ana !== '') {
            $parca[] = $ana;
        }
        if ($ek !== '') {
            $parca[] = $ek;
        }

        $kaynak = $this->metin($x['kaynak'] ?? '', 200);
        $dogru = ! empty($x['dogrulandi']) ? 'belgede doğrulandı' : 'belgede doğrulanamadı, kontrol edin';
        $parca[] = 'Kaynak (belge analizi #' . $a->id . ', ' . $dogru . ')' . ($kaynak !== '' ? ': “' . $kaynak . '”' : '');

        return implode("\n\n", $parca);
    }

    private function gorevOlustur(Project $proje, array $f, Analysis $a, array &$sayi): void
    {
        $baslik = $this->metin($f['baslik'] ?? '', 255);

        if ($baslik === '' || Task::where('project_id', $proje->id)->where('title', $baslik)->exists()) {
            $sayi['atlanan']++;
            return;
        }

        Task::create([
            'project_id'         => $proje->id,
            'title'              => $baslik,
            'assigned_to'        => 'Atanmadı',
            'start_date'         => $f['baslangic'] ?? null,
            'due_date'           => $f['bitis'] ?? null,
            'progress'           => 0,
            'status'             => 'Yapılacak',
            'planned_budget'     => is_numeric($f['butce'] ?? null) ? $f['butce'] : 0,
            'deliverable_status' => 'Bekliyor',
            'description'        => $this->aciklama($f, $a),
        ]);

        $sayi['gorev']++;
    }

    private function riskOlustur(Project $proje, array $r, Analysis $a, array &$sayi): void
    {
        $baslik = $this->metin($r['baslik'] ?? '', 255);

        if ($baslik === '' || Risk::where('project_id', $proje->id)->where('title', $baslik)->exists()) {
            $sayi['atlanan']++;
            return;
        }

        // Düşük/Orta/Yüksek -> 1-5 ölçeğinde 2/3/4
        $olcek = ['Düşük' => 2, 'Orta' => 3, 'Yüksek' => 4];
        $olasilik = $olcek[$r['olasilik'] ?? ''] ?? null;
        $etki = $olcek[$r['etki'] ?? ''] ?? null;
        $ikisiVar = $olasilik !== null && $etki !== null;

        $ek = $ikisiVar ? '' : 'Olasılık veya etki belgede belirtilmemiş; lütfen değerlendirip girin.';
        $onlem = $this->metin($r['onlem'] ?? '', 600);

        Risk::create([
            'project_id'        => $proje->id,
            'kind'              => 'Risk',
            'title'             => $baslik,
            'description'       => $this->aciklama($r, $a, $ek),
            'probability'       => $ikisiVar ? $olasilik : null,
            'impact'            => $ikisiVar ? $etki : null,
            'score'             => $ikisiVar ? $olasilik * $etki : null,
            'preventive_action' => $onlem !== '' ? $onlem : null,
            'status'            => 'Açık',
        ]);

        $sayi['risk']++;
    }

    private function rolBul(string $rol): string
    {
        $k = mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $rol), 'UTF-8');

        if (str_contains($k, 'koordinat')) {
            return 'Koordinatör';
        }
        if (str_contains($k, 'ilişkili')) {
            return 'İlişkili ortak';
        }
        if (str_contains($k, 'hizmet') || str_contains($k, 'danışman')) {
            return 'Hizmet sağlayıcı';
        }

        return 'Ortak';
    }

    private function partnerOlustur(Project $proje, array $p, Analysis $a, array &$sayi): void
    {
        $ad = $this->metin($p['ad'] ?? '', 255);

        if ($ad === '') {
            $sayi['atlanan']++;
            return;
        }

        // Aynı adlı partner varsa onu kullan (ad sütunu benzersiz)
        $partner = Partner::where('name', $ad)->first();
        if (! $partner) {
            $ulke = $this->metin($p['ulke'] ?? '', 80);
            $partner = Partner::create(['name' => $ad, 'country' => $ulke !== '' ? $ulke : null]);
        }

        $kayit = ProjectPartner::firstOrCreate(
            ['project_id' => $proje->id, 'partner_id' => $partner->id],
            [
                'role'             => $this->rolBul($this->metin($p['rol'] ?? '', 120)),
                'status'           => 'Aday',
                'documents_status' => 'Eksik',
                'note'             => $this->aciklama($p, $a, ($p['rol'] ?? '') !== '' ? 'Belgedeki rol: ' . $this->metin($p['rol'], 120) : ''),
            ]
        );

        if ($kayit->wasRecentlyCreated) {
            $sayi['partner']++;
        } else {
            $sayi['atlanan']++;
        }
    }

    // Proje bütçesi boşsa (0) belgedeki toplamı yazar; dolu bütçeyi ezmez
    private function butceYaz(Project $proje, array $b, array &$sayi): void
    {
        if (! is_numeric($b['toplam'] ?? null) || (float) $proje->budget != 0.0) {
            $sayi['atlanan']++;
            return;
        }

        $proje->budget = (float) $b['toplam'];
        if (in_array($b['para_birimi'] ?? null, array_keys(Project::CURRENCIES), true)) {
            $proje->currency = $b['para_birimi'];
        }
        $proje->save();

        $sayi['butce'] = 1;
    }
}