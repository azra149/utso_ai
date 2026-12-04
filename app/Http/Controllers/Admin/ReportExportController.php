<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Support\Gates;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Raporların gerçek PDF ve Excel (.xlsx) çıktıları.
 * Veriyi, mevcut ReportController'ın hazırladığı verilerden alır; böylece ekrandaki rapor ile aynıdır.
 * Adresler:  ?format=pdf   veya   ?format=xlsx
 */
class ReportExportController extends Controller
{
    // ---------------------------------------------------------------- Yönetim raporu
    public function yonetim(Request $request)
    {
        $v = app(ReportController::class)->management()->getData();

        $ozet = [
            ['Toplam proje', (int) $v['asamalar']->sum()],
            ['Yürüyen proje', $v['ilerleme']->count()],
            ['Genel ilerleme', $v['genelIlerleme'] !== null ? '%' . $v['genelIlerleme'] : '-'],
            ['Geciken faaliyet', $v['gecikenler']->count()],
            ['Kritik / yüksek risk', $v['riskler']->count()],
            ['Karar bekleyen konu', $v['kararlar']->count()],
        ];

        $bolumler = [
            [
                'baslik'   => '1. Aşamalara göre projeler',
                'kolonlar' => ['Aşama', 'Proje sayısı'],
                'satirlar' => $v['asamalar']->map(fn ($adet, $asama) => [(string) $asama, $adet])->values()->all(),
            ],
            [
                'baslik'   => '2. Yürüyen projelerin ilerlemesi',
                'kolonlar' => ['Proje', 'Aşama', 'Faaliyet', 'Tamamlanan', 'İlerleme', 'Geciken', 'Planlanan', 'Harcanan'],
                'satirlar' => $v['ilerleme']->map(fn ($s) => [
                    $s['proje']->title,
                    $s['proje']->stage,
                    $s['faaliyet'],
                    $s['tamam'],
                    $s['ilerleme'] !== null ? '%' . $s['ilerleme'] : '-',
                    $s['geciken'],
                    $s['planli'],
                    $s['harcanan'],
                ])->values()->all(),
            ],
            [
                'baslik'   => '3. Kritik ve yüksek riskler',
                'kolonlar' => ['Proje', 'Risk', 'Puan', 'Sorumlu', 'Durum'],
                'satirlar' => $v['riskler']->map(fn ($r) => [
                    optional($r->project)->title, $r->title, $r->score, $r->responsible, $r->status,
                ])->values()->all(),
            ],
            [
                'baslik'   => '4. Geciken faaliyetler',
                'kolonlar' => ['Proje', 'Faaliyet', 'Sorumlu', 'Bitiş', 'Durum'],
                'satirlar' => $v['gecikenler']->map(fn ($t) => [
                    optional($t->project)->title, $t->title, $t->assigned_to, $this->tarih($t->due_date), $t->status,
                ])->values()->all(),
            ],
            [
                'baslik'   => '5. Bütçe sapmaları',
                'kolonlar' => ['Proje', 'Sapma türü', 'Tutar', 'Karşılaştırılan tutar'],
                'satirlar' => collect($v['sapmalar'])->map(fn ($s) => [
                    $s['proje']->title, $s['tur'], $s['a'], $s['b'],
                ])->values()->all(),
            ],
            [
                'baslik'   => '6. Partner sorunları',
                'kolonlar' => ['Proje', 'Ortak', 'Durum', 'Belge durumu'],
                'satirlar' => $v['partnerSorunlari']->map(fn ($p) => [
                    optional($p->project)->title, optional($p->partner)->name, $p->status, $p->documents_status,
                ])->values()->all(),
            ],
            [
                'baslik'   => '7. Karar bekleyen konular',
                'kolonlar' => ['Tür', 'Konu'],
                'satirlar' => $v['kararlar']->map(fn ($k) => [$k['tur'], $k['konu']])->values()->all(),
            ],
            [
                'baslik'   => '8. Önümüzdeki 30 gün: Radar çağrıları',
                'kolonlar' => ['Kurum', 'Çağrı', 'Son başvuru'],
                'satirlar' => $v['yaklasanRadar']->map(fn ($c) => [
                    $c->source, $c->title, $this->tarih($c->deadline),
                ])->values()->all(),
            ],
            [
                'baslik'   => '9. Önümüzdeki 30 gün: Fon havuzu çağrıları',
                'kolonlar' => ['Kurum', 'Çağrı', 'Son başvuru'],
                'satirlar' => $v['yaklasanFon']->map(fn ($c) => [
                      $c->institution, $c->title, $this->tarih($c->deadline),
                ])->values()->all(),
            ],
            [
                'baslik'   => '10. Süresi dolmuş veya 30 gün içinde dolacak sözleşmeler',
                'kolonlar' => ['Proje', 'Sözleşme türü', 'Referans no', 'Bitiş', 'Durum'],
                'satirlar' => $v['sozlesmeler']->map(fn ($s) => [
                    optional($s->project)->title, $s->kind, $s->reference_no, $this->tarih($s->end_date), $s->status,
                ])->values()->all(),
            ],
            [
                'baslik'   => '11. Kurumsal hizmete dönüşüm (Hafıza Kartları)',
                'kolonlar' => ['Proje', 'Hizmet', 'Durum', 'Başlangıç'],
                'satirlar' => $v['hizmetler']->map(fn ($h) => [
                    optional($h->project)->title, $h->service_name, $h->service_status, $this->tarih($h->service_start),
                ])->values()->all(),
            ],
        ];

        return $this->cikti($request, 'yonetim-raporu-' . now()->format('Ymd'), 'Yönetim Raporu', 'UTSO Proje Departmanı', $ozet, $bolumler);
    }

    // ---------------------------------------------------------------- Teknik rapor
    public function teknik(Request $request, Project $project)
    {
        $v = app(ReportController::class)->technical(Request::create('/', 'GET'), $project)->getData();

        $ozet = [
            ['Faaliyet sayısı', $v['tasks']->count()],
            ['Ortalama ilerleme', $v['ilerleme'] !== null ? '%' . $v['ilerleme'] : '-'],
            ['Çıktı sayısı', $v['ciktilar']->count()],
            ['Gösterge gerçekleşme ort.', $v['gostergeOrt'] !== null ? '%' . $v['gostergeOrt'] : '-'],
        ];

        $kapilar = [];
        foreach (Gates::TANIM as $kod => $tanim) {
            $kapilar[] = [$tanim['baslik'] ?? $kod, optional($v['gates']->get($kod))->status ?? 'Başlamadı'];
        }

        $bolumler = [
            [
                'baslik'   => '1. Faaliyetler',
                'kolonlar' => ['Faaliyet', 'Sorumlu', 'Başlangıç', 'Bitiş', 'Durum', 'İlerleme %'],
                'satirlar' => $v['tasks']->map(fn ($t) => [
                    $t->title, $t->assigned_to, $this->tarih($t->start_date), $this->tarih($t->due_date), $t->status, $t->progress,
                ])->values()->all(),
            ],
            [
                'baslik'   => '2. Çıktılar',
                'kolonlar' => ['Faaliyet', 'Çıktı', 'Çıktı durumu'],
                'satirlar' => $v['ciktilar']->map(fn ($t) => [$t->title, $t->deliverable, $t->deliverable_status])->values()->all(),
            ],
            [
                'baslik'   => '3. Göstergeler',
                'kolonlar' => ['Faaliyet', 'Gösterge', 'Hedef', 'Gerçekleşen', 'Gerçekleşme'],
                'satirlar' => $v['gostergeler']->map(fn ($t) => [
                    $t->title, $t->indicator, $t->indicator_target, $t->indicator_actual,
                    $t->indicator_percent !== null ? '%' . round($t->indicator_percent) : '-',
                ])->values()->all(),
            ],
            [
                'baslik'   => '4. Karar kapıları',
                'kolonlar' => ['Kapı', 'Durum'],
                'satirlar' => $kapilar,
            ],
            [
                'baslik'   => '5. Proje dosyasındaki belge sayıları',
                'kolonlar' => ['Klasör', 'Belge adedi'],
                'satirlar' => $v['belgeSayilari']->map(fn ($adet, $klasor) => [(string) $klasor, $adet])->values()->all(),
            ],
        ];

        return $this->cikti(
            $request,
            'teknik-rapor-' . Str::slug($project->title) . '-' . now()->format('Ymd'),
            'Teknik Rapor',
            $project->title,
            $ozet,
            $bolumler
        );
    }

    // ---------------------------------------------------------------- Finansal rapor
    public function finansal(Request $request, Project $project)
    {
        $v = app(ReportController::class)->financial(Request::create('/', 'GET'), $project)->getData();

        $planli = (float) $v['planli'];
        $harcanan = (float) $v['harcanan'];

        $ozet = [
            ['Planlanan', $planli],
            ['Harcanan', $harcanan],
            ['Sapma', $harcanan - $planli],
            ['Gerçekleşme', $planli > 0 ? '%' . round($harcanan / $planli * 100) : '-'],
        ];

        $bolumler = [
            [
                'baslik'   => '1. Faaliyet bütçeleri',
                'kolonlar' => ['Faaliyet', 'Durum', 'Planlanan', 'Harcanan', 'Sapma', 'Gerçekleşme'],
                'satirlar' => $v['tasks']->map(function ($t) {
                    $p = (float) $t->planned_budget;
                    $h = (float) $t->actual_spent;

                    return [$t->title, $t->status, $p, $h, $h - $p, $p > 0 ? '%' . round($h / $p * 100) : '-'];
                })->values()->all(),
            ],
            [
                'baslik'   => '2. Ödemeler ve faturalar',
                'kolonlar' => ['Fatura no', 'Fatura tarihi', 'Tedarikçi', 'Tutar', 'Ödeme tarihi', 'Durum'],
                'satirlar' => $v['odemeler']->map(fn ($o) => [
                    $o->invoice_no, $this->tarih($o->invoice_date), $o->vendor, (float) $o->amount, $this->tarih($o->payment_date), $o->status,
                ])->values()->all(),
            ],
            [
                'baslik'   => '3. Ortak payları',
                'kolonlar' => ['Ortak', 'Rol', 'Bütçe payı', 'Durum', 'Belge durumu'],
                'satirlar' => $v['partnerler']->map(fn ($p) => [
                    optional($p->partner)->name, $p->role, $p->budget_share, $p->status, $p->documents_status,
                ])->values()->all(),
            ],
        ];

        return $this->cikti(
            $request,
            'finansal-rapor-' . Str::slug($project->title) . '-' . now()->format('Ymd'),
            'Finansal Rapor',
            $project->title,
            $ozet,
            $bolumler
        );
    }

    // ---------------------------------------------------------------- ortak çıktı üretimi
    private function cikti(Request $request, string $dosya, string $baslik, string $alt, array $ozet, array $bolumler)
    {
        if ($request->query('format') === 'xlsx') {
            return $this->xlsx($dosya, $ozet, $bolumler);
        }

        $logoYolu = public_path('images/utso-logo.png');
        if (! is_file($logoYolu)) {
            $logoYolu = public_path('images/utso_logo.png');
        }
        $logo = is_file($logoYolu) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoYolu)) : null;

        return Pdf::loadView('admin.reports.pdf', [
            'baslik'   => $baslik,
            'alt'      => $alt,
            'ozet'     => $ozet,
            'bolumler' => $bolumler,
            'logo'     => $logo,
            'tarih'    => now()->format('d.m.Y H:i'),
            'olusturan' => optional($request->user())->name,
        ])->setPaper('a4', 'landscape')->download($dosya . '.pdf');
    }

    private function xlsx(string $dosya, array $ozet, array $bolumler)
    {
        $ss = new Spreadsheet();
        $ss->removeSheetByIndex(0);

        // "=" ile başlayan metin Excel'de formül sanılmasın
        $guvenli = fn ($d) => is_string($d) && str_starts_with($d, '=') ? "'" . $d : $d;

        $tum = array_merge(
            [['baslik' => 'Özet', 'kolonlar' => ['Başlık', 'Değer'], 'satirlar' => $ozet]],
            $bolumler
        );

        foreach ($tum as $i => $b) {
            $sheet = new Worksheet($ss, $this->sayfaAdi($b['baslik'], $i));
            $ss->addSheet($sheet);

            $satirlar = [array_map($guvenli, $b['kolonlar'])];
            foreach ($b['satirlar'] as $s) {
                $satirlar[] = array_map($guvenli, array_values($s));
            }
            $sheet->fromArray($satirlar, null, 'A1');

            $kolonSayisi = max(1, count($b['kolonlar']));
            $baslikAlani = 'A1:' . Coordinate::stringFromColumnIndex($kolonSayisi) . '1';

            $stil = $sheet->getStyle($baslikAlani);
            $stil->getFont()->setBold(true);
            $stil->getFont()->getColor()->setRGB('FFFFFF');
            $stil->getFill()->setFillType(Fill::FILL_SOLID);
            $stil->getFill()->getStartColor()->setRGB('142D4E');

            for ($k = 1; $k <= $kolonSayisi; $k++) {
                $sheet->getColumnDimensionByColumn($k)->setAutoSize(true);
            }
            $sheet->freezePane('A2');
        }

        $ss->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($ss) {
            (new Xlsx($ss))->save('php://output');
        }, $dosya . '.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function sayfaAdi(string $baslik, int $sira): string
    {
        $ad = trim(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $baslik));
        $ad = Str::limit($ad, 28, '');

        return $ad !== '' ? $ad : 'Sayfa' . ($sira + 1);
    }

    private function tarih($deger): string
    {
        return $deger ? Carbon::parse($deger)->format('d.m.Y') : '';
    }
}
