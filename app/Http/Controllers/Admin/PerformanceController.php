<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demand;
use App\Models\Evaluation;
use App\Models\ExternalCall;
use App\Models\FundingCall;
use App\Models\KpiEntry;
use App\Models\Partner;
use App\Models\Project;
use App\Models\ProjectGate;
use App\Models\ProjectPartner;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Belgedeki 16 performans göstergesi, Stratejik Plan Hedef 5.1 ve Kapı 5 (dönemsel performans).
 */
class PerformanceController extends Controller
{
    private const BASVURU = ['Başvuruldu', 'Değerlendirmede', 'Revizyon / Açıklama Talebi', 'Kabul', 'Red', 'Sözleşme', 'Uygulama', 'Tamamlandı'];
    private const KABUL = ['Kabul', 'Sözleşme', 'Uygulama', 'Tamamlandı'];
    private const AKTIF = ['Kabul', 'Sözleşme', 'Uygulama'];

    // Sistemde karşılığı olmayan, elle girilen göstergeler
    public const MANUEL = [
        'uye'               => 'Projelerden yararlanan üye sayısı',
        'firma'             => 'Projelerden yararlanan firma sayısı',
        'yeni_hizmet'       => 'Oluşturulan yeni TSO hizmeti sayısı',
        'surdurulen_hizmet' => 'Proje sonrası sürdürülen hizmet sayısı',
    ];

    private function paraMetni(array $toplamlar): string
    {
        $parcalar = [];
        foreach ($toplamlar as $pb => $tutar) {
            if ($tutar > 0) {
                $parcalar[] = number_format($tutar, 0, ',', '.') . ' ' . (Project::CURRENCIES[$pb] ?? $pb);
            }
        }

        return $parcalar ? implode(' + ', $parcalar) : '—';
    }

    private function yuzde($pay, $payda): ?int
    {
        return $payda > 0 ? (int) round($pay / $payda * 100) : null;
    }

    public function index(Request $request)
    {
        $yil = (int) $request->input('yil', now()->year);
        if ($yil < 2020 || $yil > now()->year + 1) {
            $yil = now()->year;
        }
        $bugun = Carbon::today();

        $projeler = Project::all();
        $yilinda = fn (Project $p) => (int) Carbon::parse($p->start_date ?: $p->created_at)->format('Y') === $yil;
        $yilProjeleri = $projeler->filter($yilinda);

        $basvuru = $yilProjeleri->whereIn('stage', self::BASVURU);
        $kabul = $yilProjeleri->whereIn('stage', self::KABUL);
        $red = $yilProjeleri->where('stage', 'Red');

        $hibe = $kabul->groupBy('currency')->map(fn ($g) => (float) $g->sum('budget'))->all();
        $aktifButce = $projeler->whereIn('stage', self::AKTIF)->groupBy('currency')->map(fn ($g) => (float) $g->sum('budget'))->all();

        // Faaliyet bazlı göstergeler (vade yılı seçilen yıl)
        $gorevler = Task::whereYear('due_date', $yil)->get();
        $vadeli = $gorevler->filter(fn ($g) => Carbon::parse($g->due_date)->lte($bugun));
        $zamaninda = $this->yuzde($vadeli->where('status', 'Tamamlandı')->count(), $vadeli->count());

        $gostergeli = $gorevler->filter(fn ($g) => (float) $g->indicator_target > 0);
        $gostergeOrani = $gostergeli->count()
            ? (int) round($gostergeli->avg(fn ($g) => min((float) $g->indicator_actual / (float) $g->indicator_target, 1) * 100))
            : null;

        // Bütçe gerçekleşme (aktif ve tamamlanan projeler, para birimine göre)
        $butceMetni = Project::whereIn('stage', array_merge(self::AKTIF, ['Tamamlandı']))
            ->withSum('tasks as plan', 'planned_budget')
            ->withSum('tasks as harca', 'actual_spent')
            ->get()
            ->groupBy('currency')
            ->map(fn ($g) => ['plan' => (float) $g->sum('plan'), 'harca' => (float) $g->sum('harca')])
            ->filter(fn ($x) => $x['plan'] > 0)
            ->map(fn ($x, $pb) => (Project::CURRENCIES[$pb] ?? $pb) . ' projeler: %' . round($x['harca'] / $x['plan'] * 100))
            ->implode(' · ');

        // Uluslararası partner sayısı
        $uluslararasi = Partner::whereIn('id', ProjectPartner::pluck('partner_id'))
            ->whereNotIn('country', ['Türkiye', 'Turkiye', 'Turkey', 'TR'])
            ->count();

        $fırsat = ExternalCall::whereYear('created_at', $yil)->count()
            + FundingCall::whereYear('created_at', $yil)
                ->whereNotIn('id', ExternalCall::whereNotNull('funding_call_id')->select('funding_call_id'))
                ->count();

        $sonuclanan = $kabul->count() + $red->count();
        $manuel = KpiEntry::where('year', $yil)->pluck('value', 'metric');
        $elle = fn ($k) => isset($manuel[$k]) ? number_format((float) $manuel[$k], 0, ',', '.') : '—';

        $gostergeler = [
            [1, 'Tespit edilen fon fırsatı sayısı', $fırsat, 'Radar kayıtları ve havuza elle eklenen çağrılar'],
            [2, 'Değerlendirilen çağrı sayısı', Evaluation::whereYear('created_at', $yil)->count(), 'Ön değerlendirme (Kapı 1) kayıtları'],
            [3, 'Oluşturulan proje fikri sayısı', Demand::whereYear('created_at', $yil)->count(), 'İhtiyaç ve talep havuzu'],
            [4, 'Başvuru yapılan proje sayısı', $basvuru->count(), 'Başvuruldu ve sonrası aşamadaki projeler'],
            [5, 'Kabul edilen proje sayısı', $kabul->count(), 'Kabul, Sözleşme, Uygulama, Tamamlandı'],
            [6, 'Proje başarı oranı', $sonuclanan ? '%' . $this->yuzde($kabul->count(), $sonuclanan) : '—', 'Kabul / (Kabul + Red)'],
            [7, 'Kazandırılan toplam hibe tutarı', $this->paraMetni($hibe), 'Kabul edilen projelerin bütçesi'],
            [8, 'Aktif proje bütçesi', $this->paraMetni($aktifButce), 'Kabul, Sözleşme ve Uygulamadaki projeler (tüm yıllar)'],
            [9, self::MANUEL['uye'], $elle('uye'), 'Elle giriş'],
            [10, self::MANUEL['firma'], $elle('firma'), 'Elle giriş'],
            [11, self::MANUEL['yeni_hizmet'], $elle('yeni_hizmet'), 'Elle giriş (Kapı 7 çıktılarına bakılabilir)'],
            [12, 'Uluslararası partner sayısı', $uluslararasi, 'Projelere bağlı, ülkesi Türkiye dışı ortaklar'],
            [13, 'Faaliyetlerin zamanında gerçekleşme oranı', is_null($zamaninda) ? '—' : '%' . $zamaninda, 'Vadesi gelen faaliyetlerden tamamlananlar'],
            [14, 'Bütçe gerçekleşme oranı', $butceMetni ?: '—', 'Harcanan / planlanan (faaliyet bütçeleri)'],
            [15, 'Gösterge gerçekleşme oranı', is_null($gostergeOrani) ? '—' : '%' . $gostergeOrani, 'Faaliyet göstergelerinde gerçekleşen / hedef'],
            [16, self::MANUEL['surdurulen_hizmet'], $elle('surdurulen_hizmet'), 'Elle giriş'],
        ];

        // Hedef 5.1 / F 5.1.1 (İş Planı)
        $kapanisOnayli = ProjectGate::where('gate', 'kapanis')->where('status', 'Onaylandı')->pluck('project_id')->all();
        $tamamlanan = $projeler->filter(fn ($p) => $p->stage === 'Tamamlandı'
            && (int) Carbon::parse($p->end_date ?: $p->updated_at)->format('Y') === $yil);
        $olumlu = $tamamlanan->filter(fn ($p) => in_array($p->id, $kapanisOnayli, true))->count();

        $hedef51 = array_map(function ($s) {
            $s['basari'] = is_null($s['gercek']) ? 0 : min($s['gercek'] / $s['hedef'], 1);
            $s['agirlikli'] = $s['basari'] * $s['agirlik'];

            return $s;
        }, [
            ['ad' => 'Proje Sayısı', 'agirlik' => 0.4, 'hedef' => 2, 'gercek' => $basvuru->count(), 'yuzde' => false],
            ['ad' => 'Kabul Edilen Proje Sayısı', 'agirlik' => 0.4, 'hedef' => 2, 'gercek' => $kabul->count(), 'yuzde' => false],
            ['ad' => 'Projenin Olumlu Kapatma Oranı', 'agirlik' => 0.2, 'hedef' => 1,
             'gercek' => $tamamlanan->count() ? $olumlu / $tamamlanan->count() : null, 'yuzde' => true],
        ]);
        $hedef51Toplam = collect($hedef51)->sum('agirlikli');

        // Kapı 5: dönemsel performans
        $donemsel = Project::whereIn('stage', self::AKTIF)->with('tasks')->orderBy('title')->get()->map(function ($p) use ($bugun) {
            $vade = $p->tasks->filter(fn ($g) => $g->due_date && Carbon::parse($g->due_date)->lte($bugun));
            $zaman = $this->yuzde($vade->where('status', 'Tamamlandı')->count(), $vade->count());

            $plan = (float) $p->tasks->sum('planned_budget');
            $butce = $this->yuzde((float) $p->tasks->sum('actual_spent'), $plan);

            $gst = $p->tasks->filter(fn ($t) => (float) $t->indicator_target > 0);
            $gosterge = $gst->count()
                ? (int) round($gst->avg(fn ($t) => min((float) $t->indicator_actual / (float) $t->indicator_target, 1) * 100))
                : null;

            $renkler = [
                is_null($zaman) ? 'gray' : ($zaman >= 80 ? 'green' : ($zaman >= 50 ? 'yellow' : 'red')),
                is_null($butce) ? 'gray' : ($butce > 100 ? 'red' : ($butce > 90 ? 'yellow' : 'green')),
                is_null($gosterge) ? 'gray' : ($gosterge >= 80 ? 'green' : ($gosterge >= 50 ? 'yellow' : 'red')),
            ];
            $genel = in_array('red', $renkler, true) ? 'red'
                : (in_array('yellow', $renkler, true) ? 'yellow' : (in_array('green', $renkler, true) ? 'green' : 'gray'));

            return [
                'id' => $p->id, 'baslik' => $p->title, 'asama' => $p->stage,
                'zaman' => $zaman, 'butce' => $butce, 'gosterge' => $gosterge,
                'renkler' => $renkler, 'genel' => $genel,
            ];
        });

        return view('admin.performance', [
            'yil'           => $yil,
            'yillar'        => range(2023, now()->year + 1),
            'gostergeler'   => $gostergeler,
            'hedef51'       => $hedef51,
            'hedef51Toplam' => $hedef51Toplam,
            'donemsel'      => $donemsel,
            'manuelAlanlar' => self::MANUEL,
            'manuel'        => $manuel,
        ]);
    }

    public function saveManual(Request $request)
    {
        $data = $request->validate([
            'yil'      => 'required|integer|min:2020|max:2100',
            'values'   => 'nullable|array',
            'values.*' => 'nullable|numeric|min:0|max:100000000',
        ]);

        foreach (array_keys(self::MANUEL) as $anahtar) {
            KpiEntry::updateOrCreate(
                ['year' => $data['yil'], 'metric' => $anahtar],
                ['value' => $data['values'][$anahtar] ?? null]
            );
        }

        return redirect()->route('admin.performance', ['yil' => $data['yil']])
            ->with('success', 'Gösterge girişleri kaydedildi.');
    }
}