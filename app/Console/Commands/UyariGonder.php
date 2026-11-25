<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\UyariServisi;
use Illuminate\Console\Command;

class UyariGonder extends Command
{
    protected $signature = 'uyari:gonder {--zorla : Bugün zaten hazırlanmış olsa da yeniden hazırla}';

    protected $description = 'Geciken işler, yaklaşan son başvurular ve onay bekleyen konular için günlük uyarı özeti hazırlar';

    public function handle(UyariServisi $servis): int
    {
        $sayac = ['gonderildi' => 0, 'zaten' => 0, 'bos' => 0, 'hata' => 0, 'yetkisiz' => 0];

        foreach (User::role(['super-admin', 'yonetici', 'uzman'])->get() as $kullanici) {
            $sonuc = $servis->uret($kullanici, (bool) $this->option('zorla'));
            $sayac[$sonuc] = ($sayac[$sonuc] ?? 0) + 1;
        }

        $this->info("{$sayac['gonderildi']} kullanıcıya uyarı özeti hazırlandı ({$sayac['zaten']} kişiye bugün zaten hazırdı, {$sayac['bos']} kişi için bildirilecek konu yok).");

        if ($sayac['hata'] > 0) {
            $this->warn("{$sayac['hata']} kullanıcı için uyarı hazırlanamadı; ayrıntı storage/logs/laravel.log dosyasında.");
        }

        return self::SUCCESS;
    }
}
