<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class GuncelleCagrilar extends Command
{
    protected $signature = 'calls:guncelle
                            {--ozet=60 : Güncellemeden sonra özetlenecek çağrı sayısı}
                            {--atla-toplama : İnternetten toplamayı atla, sadece aktar ve özetle}
                            {--kaynak=* : Sadece bu kaynakları topla (adının bir kısmı yeter)}';

    protected $description = 'Çağrıları internetten toplar, veritabanına aktarır ve yapay zekâ ile özetler (3 işlem tek komutta)';

    public function handle(): int
    {
        $kilit = storage_path('app/collector/guncelleme.kilit');
        if (! is_dir(dirname($kilit))) {
            @mkdir(dirname($kilit), 0777, true);
        }
        file_put_contents($kilit, now()->toDateTimeString());

        try {
            if (! $this->option('atla-toplama')) {
                $python = config('services.python_bin');
                $komut = [$python, base_path('collector/collect_calls.py')];

                foreach ((array) $this->option('kaynak') as $kaynak) {
                    $komut[] = '--kaynak';
                    $komut[] = $kaynak;
                }

                $this->info('1/3  Çağrılar internetten toplanıyor (uzun sürebilir)...');

                $islem = new Process($komut, base_path());
                $islem->setTimeout(5400);
                $islem->setEnv(['PYTHONIOENCODING' => 'utf-8']);
                $islem->run(function ($tip, $cikti) {
                    $this->getOutput()->write($cikti);
                });

                if (! $islem->isSuccessful()) {
                    $this->error('Toplayıcı hata verdi. Python kurulu mu? Gerekirse .env dosyasına PYTHON_BIN=python yazın (tam yolu da yazılabilir).');

                    return self::FAILURE;
                }
            }

            $this->info('2/3  Çağrılar veritabanına aktarılıyor...');
            $this->call('calls:import');

            $this->info('3/3  Yapay zekâ özetleri hazırlanıyor...');
            $this->call('calls:summarize', ['--limit' => max(1, (int) $this->option('ozet')), '--bekle' => 2]);

            $this->info('Güncelleme tamamlandı.');

            return self::SUCCESS;
        } finally {
            @unlink($kilit);
        }
    }
}
