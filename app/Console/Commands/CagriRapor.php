<?php

namespace App\Console\Commands;

use App\Models\ExternalCall;
use Illuminate\Console\Command;

class CagriRapor extends Command
{
    protected $signature = 'calls:rapor
                            {--liste : Sorunlu çağrıların başlık ve adreslerini de yaz}
                            {--kaynak= : Sadece bu kaynak (adının bir kısmı yeter)}';

    protected $description = 'Çağrılarda eksik son başvuru tarihi ve eksik/yarım özet sayısını kaynak bazında gösterir';

    public function handle(): int
    {
        $sorgu = ExternalCall::selectRaw('id, source, title, url, deadline, ai_summary, LENGTH(raw_content) as metin_uzunluk');

        if ($kaynak = trim((string) $this->option('kaynak'))) {
            $sorgu->where('source', 'like', '%' . $kaynak . '%');
        }

        $tum = $sorgu->get();

        if ($tum->isEmpty()) {
            $this->info('Veritabanında çağrı yok. Önce: php artisan calls:guncelle');

            return self::SUCCESS;
        }

        $bugun = now()->toDateString();
        $sorunlu = [];
        $satirlar = [];
        $toplam = ['n' => 0, 'gecmis' => 0, 'tarihsiz' => 0, 'ozetsiz' => 0, 'zayif' => 0, 'kisa' => 0];

        foreach ($tum->groupBy('source')->sortKeys() as $kaynakAdi => $grup) {
            $s = ['n' => $grup->count(), 'gecmis' => 0, 'tarihsiz' => 0, 'ozetsiz' => 0, 'zayif' => 0, 'kisa' => 0];

            foreach ($grup as $c) {
                $ozet = trim((string) $c->ai_summary);
                $tarihsiz = empty($c->deadline);
                // Süresi geçmiş çağrılar Radar'da görünmez ve özetlenmez; eksik sayılmaz
                $gecmis = ! $tarihsiz && mb_substr((string) $c->deadline, 0, 10) < $bugun;
                $ozetsiz = ! $gecmis && $ozet === '';
                $zayif = ! $gecmis && $ozet !== '' && (str_starts_with($ozet, 'Bu sayfadan özet') || mb_strlen($ozet) < 50);
                $kisa = ! $gecmis && (int) $c->metin_uzunluk < 150;

                $s['gecmis'] += $gecmis ? 1 : 0;
                $s['tarihsiz'] += $tarihsiz ? 1 : 0;
                $s['ozetsiz'] += $ozetsiz ? 1 : 0;
                $s['zayif'] += $zayif ? 1 : 0;
                $s['kisa'] += $kisa ? 1 : 0;

                if (! $gecmis && ($tarihsiz || $ozetsiz || $zayif)) {
                    $sorunlu[] = [
                        'kaynak' => $kaynakAdi,
                        'baslik' => $c->title,
                        'url'    => $c->url,
                        'sorun'  => implode(', ', array_filter([
                            $tarihsiz ? 'tarih yok' : null,
                            $ozetsiz ? 'özet yok' : null,
                            $zayif ? 'özet yarım' : null,
                            $kisa ? 'sayfa metni kısa' : null,
                        ])),
                    ];
                }
            }

            foreach ($s as $k => $v) {
                $toplam[$k] += $v;
            }

            $satirlar[] = [mb_substr((string) $kaynakAdi, 0, 38), $s['n'], $s['gecmis'], $s['tarihsiz'], $s['ozetsiz'], $s['zayif'], $s['kisa']];
        }

        $satirlar[] = ['TOPLAM', $toplam['n'], $toplam['gecmis'], $toplam['tarihsiz'], $toplam['ozetsiz'], $toplam['zayif'], $toplam['kisa']];

        $this->table(['Kaynak', 'Çağrı', 'Süresi geçmiş', 'Tarihi yok', 'Özeti yok', 'Özeti yarım', 'Metni kısa'], $satirlar);
        $this->line('Not: Özet/metin sütunları yalnızca süresi geçmemiş (Radar\'da görünen) çağrıları sayar.');
        $this->line('"Metni kısa" çok olan kaynakta sayfa içeriği alınamıyor demektir (site yapısı ya da JavaScript).');
        $this->line('Bazı çağrılar gerçekten "sürekli açık" olabilir; tarihi olmaması her zaman hata değildir.');

        if ($this->option('liste')) {
            $this->newLine();
            foreach (array_slice($sorunlu, 0, 60) as $r) {
                $this->line('• [' . $r['kaynak'] . '] ' . mb_substr((string) $r['baslik'], 0, 70) . '  (' . $r['sorun'] . ')');
                $this->line('    ' . $r['url']);
            }
            if (count($sorunlu) > 60) {
                $this->line('... ve ' . (count($sorunlu) - 60) . ' tane daha.');
            }
        }

        return self::SUCCESS;
    }
}
