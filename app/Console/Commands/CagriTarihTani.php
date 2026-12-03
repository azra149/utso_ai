<?php

namespace App\Console\Commands;

use App\Models\ExternalCall;
use Illuminate\Console\Command;

class CagriTarihTani extends Command
{
    protected $signature = 'calls:tarih-tani
                            {--kaynak= : Sadece bu kaynak (adının bir kısmı yeter)}
                            {--limit=15 : Kaç çağrının ayrıntısı yazılsın}
                            {--yok : Metinde tarih bulunmayan çağrıların başlığını ve metin başlangıcını da yaz}';

    protected $description = 'Son başvuru tarihi boş çağrılarda sayfa metninde tarih var mı yok mu, varsa nasıl yazılmış gösterir';

    public function handle(): int
    {
        $sorgu = ExternalCall::whereNull('deadline')->whereNotNull('raw_content');

        if ($kaynak = trim((string) $this->option('kaynak'))) {
            $sorgu->where('source', 'like', '%' . $kaynak . '%');
        }

        $liste = $sorgu->orderBy('source')->get(['id', 'source', 'title', 'url', 'raw_content']);

        if ($liste->isEmpty()) {
            $this->info('Tarihi boş çağrı yok.');

            return self::SUCCESS;
        }

        $ay = 'ocak|şubat|subat|mart|nisan|mayıs|mayis|haziran|temmuz|ağustos|agustos|eylül|eylul|ekim|kasım|kasim|aralık|aralik'
            . '|january|february|march|april|may|june|july|august|september|october|november|december';
        $tarihDeseni = '/\d{1,2}\s*[.\/-]\s*\d{1,2}\s*[.\/-]\s*\d{2,4}|\d{1,2}\s+(?:' . $ay . ')\b[^\n]{0,20}|(?:' . $ay . ')\s+\d{1,2}\b[^\n]{0,20}/iu';

        $tarihVar = 0;
        $tarihYok = 0;
        $kisa = 0;
        $ornekler = [];

        foreach ($liste as $c) {
            $metin = (string) $c->raw_content;

            if (mb_strlen($metin) < 150) {
                $kisa++;
                $ornekler[] = [$c, 'kisa', []];

                continue;
            }

            $satirlar = [];
            foreach (preg_split('/\R/u', $metin) ?: [] as $satir) {
                $satir = trim($satir);
                if ($satir !== '' && preg_match($tarihDeseni, $satir)) {
                    $satirlar[] = mb_substr($satir, 0, 150);
                    if (count($satirlar) >= 3) {
                        break;
                    }
                }
            }

            if ($satirlar) {
                $tarihVar++;
                $ornekler[] = [$c, 'var', $satirlar];
            } else {
                $tarihYok++;
                $ornekler[] = [$c, 'yok', []];
            }
        }

        $this->table(['Tarihi boş çağrılar', 'Sayı'], [
            ['Sayfa metni çok kısa (içerik alınamamış)', $kisa],
            ['Metinde hiç tarih yok (sürekli açık program olabilir)', $tarihYok],
            ['Metinde başka tarihler var (çoğu karar/güncelleme/etkinlik tarihi; elle bak)', $tarihVar],
            ['TOPLAM', $liste->count()],
        ]);

        // Asıl işe yarayanlar: metinde tarih olup yakalanamayanlar
        $limit = max(1, (int) $this->option('limit'));
        $gosterilen = 0;

        foreach ($ornekler as [$c, $tur, $satirlar]) {
            if ($tur !== 'var') {
                continue;
            }
            $this->newLine();
            $this->line('• [' . $c->source . '] ' . mb_substr((string) $c->title, 0, 80));
            $this->line('  ' . $c->url);
            foreach ($satirlar as $s) {
                $this->line('    > ' . $s);
            }
            if (++$gosterilen >= $limit) {
                break;
            }
        }

        // Metinde hiç tarih olmayanlar: sayfada ne yazdığını görmek için metnin başı
        if ($this->option('yok')) {
            $this->newLine();
            $this->info('--- Metninde hiç tarih bulunmayan çağrılar (metnin ilk 220 karakteri) ---');
            $gosterilen = 0;
            foreach ($ornekler as [$c, $tur]) {
                if ($tur === 'var') {
                    continue;
                }
                $this->newLine();
                $this->line('• [' . $c->source . '] ' . mb_substr((string) $c->title, 0, 80) . '  (' . ($tur === 'kisa' ? 'metin kısa' : 'tarih yok') . ')');
                $this->line('  ' . $c->url);
                $this->line('    ' . mb_substr(preg_replace('/\s+/u', ' ', (string) $c->raw_content), 0, 220));
                if (++$gosterilen >= $limit) {
                    break;
                }
            }
        }

        return self::SUCCESS;
    }
}
