<?php

namespace App\Console\Commands;

use App\Models\ExternalCall;
use Illuminate\Console\Command;

class CagriTemizle extends Command
{
    protected $signature = 'calls:temizle
                            {--sil : Gerçekten sil (bu seçenek yoksa sadece listeler)}';

    protected $description = 'Çağrı olmayan kayıtları (haber, duyuru, sonuç listesi vb.) bulur; --sil ile siler';

    public function handle(): int
    {
        $silinecek = ExternalCall::whereNull('funding_call_id')
            ->get(['id', 'source', 'title'])
            ->filter(fn ($c) => ExternalCall::cagriDegil($c->source, $c->title));

        if ($silinecek->isEmpty()) {
            $this->info('Temizlenecek kayıt yok.');

            return self::SUCCESS;
        }

        $this->info($silinecek->count() . ' çağrı olmayan kayıt bulundu:');
        foreach ($silinecek->groupBy('source') as $kaynak => $grup) {
            $this->line('  [' . $kaynak . '] ' . $grup->count() . ' kayıt');
            foreach ($grup->take(5) as $c) {
                $this->line('      - ' . mb_substr((string) $c->title, 0, 80));
            }
            if ($grup->count() > 5) {
                $this->line('      ... ve ' . ($grup->count() - 5) . ' tane daha');
            }
        }

        if (! $this->option('sil')) {
            $this->comment('Hiçbir şey silinmedi. Silmek için: php artisan calls:temizle --sil');

            return self::SUCCESS;
        }

        ExternalCall::whereIn('id', $silinecek->pluck('id'))->delete();
        $this->info($silinecek->count() . ' kayıt silindi.');

        return self::SUCCESS;
    }
}
