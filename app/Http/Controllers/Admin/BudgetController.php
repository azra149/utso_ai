<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BudgetItem;
use App\Models\Project;
use App\Models\ProjectPartner;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Detaylı bütçe yönetimi: Faaliyet → Gider → Gerekçe → Miktar → Birim maliyet → Toplam → Finansman kaynağı
 */
class BudgetController extends Controller
{
    // Uygun olmayan maliyet olabilecek ifadeler (uyarı verir, karar insanındır)
    private const ANAHTAR_KELIMELER = ['kdv', 'faiz', 'ceza', 'kar payı', 'kâr payı', 'kur farkı', 'hediye', 'alkol', 'vergi'];

    // Yönetim giderlerinin doğrudan maliyetlere oranı için varsayılan eşik (%). Çağrı rehberine göre ayarlayın.
    private const YONETIM_ORANI_ESIGI = 15;

    private function rules(): array
    {
        return [
            'category'           => ['required', Rule::in(BudgetItem::CATEGORIES)],
            'description'        => 'required|string|max:255',
            'justification'      => 'nullable|string|max:2000',
            'task_id'            => 'nullable|exists:tasks,id',
            'project_partner_id' => 'nullable|exists:project_partners,id',
            'quantity'           => 'required|numeric|min:0|max:1000000',
            'unit'               => 'nullable|string|max:40',
            'unit_cost'          => 'required|numeric|min:0|max:1000000000',
            'funding_source'     => ['required', Rule::in(BudgetItem::SOURCES)],
            'eligible'           => 'required|in:0,1',
            'ineligible_reason'  => 'required_if:eligible,0|nullable|string|max:255',
            'other_funding'      => 'nullable|string|max:255',
        ];
    }

    private function messages(): array
    {
        return ['ineligible_reason.required_if' => 'Uygun olmayan maliyet için gerekçeyi yazın.'];
    }

    private function iliskiHatasi(Project $project, array $data): ?string
    {
        if (! empty($data['task_id']) && ! Task::where('id', $data['task_id'])->where('project_id', $project->id)->exists()) {
            return 'Seçilen faaliyet bu projeye ait değil.';
        }
        if (! empty($data['project_partner_id']) && ! ProjectPartner::where('id', $data['project_partner_id'])->where('project_id', $project->id)->exists()) {
            return 'Seçilen ortak bu projeye bağlı değil.';
        }

        return null;
    }

    private function kucuk(string $s): string
    {
        return mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $s), 'UTF-8');
    }

    private function para($n): string
    {
        return number_format((float) $n, 0, ',', '.');
    }

    // Belgedeki bütçe kontrolleri (kural tabanlı)
    private function kontroller(Project $project, $items, $tasks, $ortaklar): array
    {
        $k = [];
        $butce = (float) $project->budget;
        $toplam = (float) $items->sum('total_cost');
        $sembol = Project::CURRENCIES[$project->currency] ?? $project->currency;

        // Aşırı / eksik bütçelendirme
        if ($butce <= 0) {
            $k[] = ['uyari', 'Proje bütçesi', 'Projenin toplam bütçesi girilmemiş.'];
        } elseif ($toplam > $butce + 0.01) {
            $k[] = ['uyari', 'Aşırı bütçelendirme', 'Kalemler toplamı proje bütçesini ' . $this->para($toplam - $butce) . ' ' . $sembol . ' aşıyor.'];
        } elseif ($toplam < $butce - 0.01) {
            $k[] = ['uyari', 'Eksik bütçelendirme', 'Proje bütçesinin ' . $this->para($butce - $toplam) . ' ' . $sembol . ' tutarı kalemlere dağıtılmamış.'];
        } else {
            $k[] = ['tamam', 'Bütçe dağılımı', 'Kalemler toplamı proje bütçesine eşit.'];
        }

        // Faaliyet–bütçe uyumu
        $butcesizFaaliyet = $tasks->filter(fn ($t) => $items->where('task_id', $t->id)->isEmpty());
        if ($butcesizFaaliyet->isNotEmpty()) {
            $k[] = ['uyari', 'Eksik bütçelendirme', $butcesizFaaliyet->count() . ' faaliyetin hiç bütçe kalemi yok: '
                . $butcesizFaaliyet->take(4)->pluck('title')->implode('; ') . ($butcesizFaaliyet->count() > 4 ? '...' : '')];
        }
        $baglantisiz = $items->whereNull('task_id')->count();
        if ($baglantisiz > 0) {
            $k[] = ['uyari', 'Faaliyet bağlantısı', $baglantisiz . ' bütçe kalemi bir faaliyete bağlı değil.'];
        }

        // Uygun olmayan maliyet
        $uygunDegil = $items->where('eligible', false);
        if ($uygunDegil->isNotEmpty()) {
            $k[] = ['bilgi', 'Uygun olmayan maliyet', $uygunDegil->count() . ' kalem uygun olmayan olarak işaretli, toplam ' . $this->para($uygunDegil->sum('total_cost')) . ' ' . $sembol . '.'];
        }
        foreach ($items->where('eligible', true) as $i) {
            $metin = $this->kucuk($i->description . ' ' . $i->justification);
            foreach (self::ANAHTAR_KELIMELER as $kelime) {
                if (str_contains($metin, $kelime)) {
                    $k[] = ['uyari', 'Uygun olmayan maliyet olabilir', '“' . $i->description . '” kaleminde “' . $kelime . '” ifadesi geçiyor, uygunluğunu kontrol edin.'];
                    break;
                }
            }
        }

        // Eş finansman
        $uygun = $items->where('eligible', true);
        $uygunToplam = (float) $uygun->sum('total_cost');
        if ($uygunToplam > 0) {
            $es = (float) $uygun->where('funding_source', '!=', 'Hibe')->sum('total_cost');
            $oran = round($es / $uygunToplam * 100, 1);
            $gerekli = null;
            $cagri = $project->fundingCall;
            if ($cagri && preg_match('/(\d+(?:[.,]\d+)?)/', (string) $cagri->cofinancing_rate, $m)) {
                $gerekli = (float) str_replace(',', '.', $m[1]);
            }
            if ($gerekli !== null && $oran + 0.01 < $gerekli) {
                $k[] = ['uyari', 'Eş finansman', 'Eş finansman oranı %' . $oran . ', çağrıda belirtilen oran %' . $gerekli . '.'];
            } elseif ($gerekli !== null) {
                $k[] = ['tamam', 'Eş finansman', 'Eş finansman oranı %' . $oran . ' (çağrıda %' . $gerekli . ').'];
            } else {
                $k[] = ['bilgi', 'Eş finansman', 'Eş finansman oranı %' . $oran . '. Çağrıda sayısal bir oran bulunamadı' . ($cagri ? ': “' . ($cagri->cofinancing_rate ?: 'girilmemiş') . '”' : '') . '.'];
            }
        }

        // Partner bütçeleri
        foreach ($ortaklar as $op) {
            $pay = $op->budget_share !== null ? (float) $op->budget_share : null;
            $ortakToplam = (float) $items->where('project_partner_id', $op->id)->sum('total_cost');
            if ($pay !== null && $ortakToplam > $pay + 0.01) {
                $k[] = ['uyari', 'Partner bütçesi', ($op->partner->name ?? 'Ortak') . ' için kalemler toplamı (' . $this->para($ortakToplam) . ') bütçe payını (' . $this->para($pay) . ') aşıyor.'];
            }
        }

        // Bütçe üst sınırları
        $cagri = $project->fundingCall;
        if ($cagri && filled($cagri->support_per_project)) {
            $hibe = (float) $uygun->where('funding_source', 'Hibe')->sum('total_cost');
            $k[] = ['bilgi', 'Bütçe üst sınırı', 'Çağrıdaki proje başına destek: “' . $cagri->support_per_project . '”. Hibe kalemleri toplamı: ' . $this->para($hibe) . ' ' . $sembol . '.'];
        }
        $yonetim = (float) $uygun->where('category', 'Yönetim giderleri')->sum('total_cost');
        $dogrudan = $uygunToplam - $yonetim;
        if ($dogrudan > 0 && $yonetim / $dogrudan * 100 > self::YONETIM_ORANI_ESIGI) {
            $k[] = ['uyari', 'Yönetim giderleri', 'Yönetim giderleri doğrudan maliyetlerin %' . round($yonetim / $dogrudan * 100, 1) . '’i. Varsayılan eşik %' . self::YONETIM_ORANI_ESIGI . ', çağrı rehberindeki sınırı kontrol edin.'];
        }

        // Çifte finansman (Bölüm 1: elle işaret)
        $baskaKaynak = $items->filter(fn ($i) => filled($i->other_funding));
        if ($baskaKaynak->isNotEmpty()) {
            $k[] = ['uyari', 'Çifte finansman', $baskaKaynak->count() . ' kalem başka bir kaynaktan da finanse ediliyor olarak işaretli. Aynı gider iki kaynağa yansıtılmamalıdır.'];
        }

        return $k;
    }

    public function index(Project $project)
    {
        $items = BudgetItem::with(['task', 'projectPartner.partner'])
            ->where('project_id', $project->id)->orderBy('category')->orderBy('id')->get();
        $tasks = $project->tasks()->orderBy('title')->get();
        $ortaklar = ProjectPartner::with('partner')->where('project_id', $project->id)->get();

        $toplam = (float) $items->sum('total_cost');
        $uygunToplam = (float) $items->where('eligible', true)->sum('total_cost');
        $esToplam = (float) $items->where('eligible', true)->where('funding_source', '!=', 'Hibe')->sum('total_cost');

        $kategoriler = $items->groupBy('category')->map(fn ($g) => ['adet' => $g->count(), 'toplam' => (float) $g->sum('total_cost')])->sortKeys();
        $kaynaklar = $items->groupBy('funding_source')->map(fn ($g) => (float) $g->sum('total_cost'));

        $ortakSatirlari = $ortaklar->map(fn ($op) => [
            'ad'     => $op->partner->name ?? ('Ortak #' . $op->id),
            'rol'    => $op->role,
            'pay'    => $op->budget_share !== null ? (float) $op->budget_share : null,
            'toplam' => (float) $items->where('project_partner_id', $op->id)->sum('total_cost'),
        ]);
        $tsoToplam = (float) $items->whereNull('project_partner_id')->sum('total_cost');

        $faaliyetSatirlari = $tasks->map(fn ($t) => [
            'ad'       => $t->title,
            'faaliyet' => (float) $t->planned_budget,
            'kalem'    => (float) $items->where('task_id', $t->id)->sum('total_cost'),
            'adet'     => $items->where('task_id', $t->id)->count(),
        ]);

        return view('admin.projects.budget', [
            'project'           => $project,
            'items'             => $items,
            'tasks'             => $tasks,
            'ortaklar'          => $ortaklar,
            'toplam'            => $toplam,
            'uygunToplam'       => $uygunToplam,
            'esOrani'           => $uygunToplam > 0 ? round($esToplam / $uygunToplam * 100, 1) : null,
            'kategoriler'       => $kategoriler,
            'kaynaklar'         => $kaynaklar,
            'ortakSatirlari'    => $ortakSatirlari,
            'tsoToplam'         => $tsoToplam,
            'faaliyetSatirlari' => $faaliyetSatirlari,
            'kontroller'        => $this->kontroller($project, $items, $tasks, $ortaklar),
            'sembol'            => Project::CURRENCIES[$project->currency] ?? $project->currency,
        ]);
    }

    public function store(Request $request, Project $project)
    {
        $data = $request->validate($this->rules(), $this->messages());

        if ($hata = $this->iliskiHatasi($project, $data)) {
            return back()->withInput()->withErrors(['task_id' => $hata]);
        }

        $data['eligible'] = (bool) (int) $data['eligible'];
        if ($data['eligible']) {
            $data['ineligible_reason'] = null;
        }

        $project->budgetItems()->create($data);

        return redirect()->route('admin.projects.budget', $project->id)->with('success', 'Bütçe kalemi eklendi.');
    }

    public function edit(BudgetItem $item)
    {
        $project = $item->project;

        return view('admin.projects.budget_edit', [
            'item'     => $item,
            'project'  => $project,
            'tasks'    => $project->tasks()->orderBy('title')->get(),
            'ortaklar' => ProjectPartner::with('partner')->where('project_id', $project->id)->get(),
        ]);
    }

    public function update(Request $request, BudgetItem $item)
    {
        $data = $request->validate($this->rules(), $this->messages());

        if ($hata = $this->iliskiHatasi($item->project, $data)) {
            return back()->withInput()->withErrors(['task_id' => $hata]);
        }

        $data['eligible'] = (bool) (int) $data['eligible'];
        if ($data['eligible']) {
            $data['ineligible_reason'] = null;
        }

        $item->update($data);

        return redirect()->route('admin.projects.budget', $item->project_id)->with('success', 'Bütçe kalemi güncellendi.');
    }

    public function destroy(BudgetItem $item)
    {
        $projeId = $item->project_id;
        $item->delete();

        return redirect()->route('admin.projects.budget', $projeId)->with('success', 'Bütçe kalemi silindi.');
    }
}