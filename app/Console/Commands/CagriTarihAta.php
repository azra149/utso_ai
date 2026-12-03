<?php

namespace App\Console\Commands;

use App\Models\ExternalCall;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CagriTarihAta extends Command
{
    protected $signature = 'calls:tarih-ata
                            {anahtar : Başlıkta veya adreste geçen ifade (örn. KA210)}
                            {tarih : Son başvuru tarihi YYYY-AA-GG (örn. 2027-03-04) ya da "temizle"}
                            {--kaynak= : Sadece bu kaynakta ara (adının bir kısmı yeter)}
                            {--onizle : Sadece eşleşenleri göster, kaydetme}';

    protected $description = 'Resmi duyurudan öğrendiğiniz son başvuru tarihini, eşleşen çağrılara elle yazar';

    public function handle(): int
    {
        $anahtar = trim((string) $this->argument('anahtar'));
        $tarihGirdi = trim((string) $this->argument('tarih'));

        if (mb_strlen($anahtar) < 3) {
            $this->error('Anahtar ifade en az 3 harf olmalı.');

            return self::FAILURE;
        }

        $temizle = mb_strtolower($tarihGirdi) === 'temizle';
        $tarih = null;

        if (! $temizle) {
            try {
                $tarih = Carbon::createFromFormat('Y-m-d', $tarihGirdi);
                if (! $tarih || $tarih->format('Y-m-d') !== $tarihGirdi) {
                    throw new \Exception('biçim');
                }
            } catch (\Throwable $e) {
                $this->error('Tarih YYYY-AA-GG biçiminde olmalı, örnek: 2027-03-04 (ya da: temizle)');

                return self::FAILURE;
            }
            $tarih = $tarih->toDateString();
        }

        $sorgu = ExternalCall::where(function ($w) use ($anahtar) {
            $w->where('title', 'like', '%' . $anahtar . '%')
              ->orWhere('url', 'like', '%' . $anahtar . '%');
        });

        if ($kaynak = trim((string) $this->option('kaynak'))) {
            $sorgu->where('source', 'like', '%' . $kaynak . '%');
        }

        $liste = $sorgu->get(['id', 'source', 'title', 'deadline']);

        if ($liste->isEmpty()) {
            $this->warn('Bu ifadeyle eşleşen çağrı yok.');

            return self::SUCCESS;
        }

        $this->info($liste->count() . ' çağrı eşleşti:');
        foreach ($liste->take(25) as $c) {
            $eski = $c->deadline ? mb_substr((string) $c->deadline, 0, 10) : 'yok';
            $this->line('  • [' . $c->source . '] ' . mb_substr((string) $c->title, 0, 70) . '  (şimdiki tarih: ' . $eski . ')');
        }
        if ($liste->count() > 25) {
            $this->line('  ... ve ' . ($liste->count() - 25) . ' tane daha.');
        }

        if ($this->option('onizle')) {
            $this->comment('Önizleme: hiçbir şey kaydedilmedi. Kaydetmek için komutu --onizle olmadan çalıştırın.');

            return self::SUCCESS;
        }

        ExternalCall::whereIn('id', $liste->pluck('id'))->update(['deadline' => $tarih]);

        $this->info($temizle
            ? 'Tarih temizlendi.'
            : 'Son başvuru tarihi ' . $tarih . ' olarak kaydedildi.');

        return self::SUCCESS;
    }
}
